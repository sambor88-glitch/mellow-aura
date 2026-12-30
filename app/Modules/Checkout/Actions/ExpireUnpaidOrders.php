<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Mail\OrderExpired;
use App\Modules\Checkout\Models\Order;
use App\Modules\Shared\Support\PersonalData;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Support\Facades\Mail;

/**
 * Closes orders by BLIK to phone or bank transfer nobody paid for in time (MA-359): the pieces and the voucher money are
 * free again, and the customer hears that she should not pay now. Each order is locked and checked on its own, so a
 * payment Kasia confirms at the same moment wins, a second run finds nothing, and one broken order never stops the rest.
 * Seats on a workshop run out by themselves, with the booking's own expires_at.
 */
class ExpireUnpaidOrders
{
    public function __construct(private CloseUnpaidOrder $close) {}

    /**
     * @return int how many orders were closed
     */
    public function __invoke(): int
    {
        return Order::query()
            ->whereIn('payment_method', PaymentMethod::manual())
            ->where('payment_status', PaymentStatus::Pending)
            ->where('payment_due_at', '<=', now())
            ->orderBy('id')
            ->get()
            ->filter(fn (Order $order) => rescue(fn () => $this->expire($order), false))
            ->count();
    }

    private function expire(Order $order): bool
    {
        if (! ($this->close)($order, onlyOverdue: true)) {
            return false;
        }

        // A customer who asked to be forgotten has no address left to write to.
        if ($order->email !== PersonalData::ERASED_EMAIL) {
            rescue(fn () => Mail::to(new Address($order->email, $order->name))->send(new OrderExpired($order->fresh()->load('items'))));
        }

        return true;
    }
}
