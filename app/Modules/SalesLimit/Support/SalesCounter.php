<?php

namespace App\Modules\SalesLimit\Support;

use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Models\Order;
use App\Modules\SalesLimit\Models\OutsideSale;
use App\Modules\SalesLimit\Models\SalesLimit;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Counts a quarter's sales for the limit of an unregistered business (MA-360), on the careful side: every paid order in
 * the quarter it was paid in, with delivery. What a voucher paid is left out, because the voucher itself was counted when
 * it was bought. Refunds are not taken off: neither a withdrawal nor a complaint keeps the amount that went back.
 */
class SalesCounter
{
    /** Payments from Checkout\Actions\SimulatePayment, where no money moved. */
    private const TEST_PAYMENTS = 'test-%';

    public function summary(Quarter $quarter): QuarterSummary
    {
        $limits = SalesLimit::query()->orderBy('valid_from')->get();
        // The limit of 1 January 2026 can be changed but not removed, so every quarter shown has one.
        $limit = $limits->last(fn (SalesLimit $limit) => $limit->valid_from->toDateString() <= $quarter->firstDay()) ?? $limits->firstOrFail();

        $paid = $this->orders()
            ->where('payment_status', PaymentStatus::Paid)
            ->where('paid_at', '>=', $quarter->startsAt())
            ->where('paid_at', '<', $quarter->next()->startsAt())
            ->where(fn (Builder $query) => $query->whereNull('payment_provider_id')->orWhere('payment_provider_id', 'not like', self::TEST_PAYMENTS))
            ->orderBy('paid_at')
            ->get();
        [$counted, $uncounted] = $paid->partition(fn (Order $order) => $this->inGrosze($order) !== null);

        $pending = $quarter->isCurrent()
            ? $this->orders()
                ->where('payment_status', PaymentStatus::Pending)
                ->whereIn('payment_method', PaymentMethod::manual())
                ->where('payment_due_at', '>', now())
                ->get()
            : new Collection;

        return new QuarterSummary(
            quarter: $quarter,
            limit: $limit->amount,
            shop: (int) $counted->sum($this->inGrosze(...)),
            shopOrders: $counted->count(),
            outside: (int) $this->outsideSales($quarter)->sum('amount'),
            uncounted: $uncounted->values(),
            pending: (int) $pending->sum(fn (Order $order) => $this->inGrosze($order) ?? 0),
            pendingOrders: $pending->count(),
            limitOutdated: $quarter->isCurrent() && $quarter->year > $limits->last()->valid_from->year,
        );
    }

    /**
     * @return Builder<OutsideSale>
     */
    public function outsideSales(Quarter $quarter): Builder
    {
        return OutsideSale::query()->where('sold_on', '>=', $quarter->firstDay())->where('sold_on', '<', $quarter->next()->firstDay());
    }

    /**
     * Orders that brought some money, apart from what vouchers paid.
     *
     * @return Builder<Order>
     */
    private function orders(): Builder
    {
        return Order::query()
            ->select(['id', 'number', 'total_gross', 'vouchers_gross', 'currency', 'eur_rate', 'paid_at'])
            ->whereColumn('total_gross', '>', 'vouchers_gross');
    }

    /** What the customer paid, in grosze; null when it was another currency and the order has no rate for it. */
    private function inGrosze(Order $order): ?int
    {
        $currency = $order->currency ?? 'PLN';

        if ($currency === 'PLN') {
            return $order->amountDue();
        }

        if ($currency !== 'EUR' || (float) $order->eur_rate <= 0) {
            return null;
        }

        // The rate is a string with four decimals („4.2537”), so 42537 ten-thousandths: no float on the way.
        $rate = (int) str_replace('.', '', (string) $order->eur_rate);

        return intdiv($order->amountDue() * $rate + 5000, 10000);
    }
}
