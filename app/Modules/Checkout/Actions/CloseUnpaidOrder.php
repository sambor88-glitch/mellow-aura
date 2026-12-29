<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Actions\SendRestockNotices;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Models\Order;
use App\Modules\Gifts\Actions\RestoreVoucherBalance;
use Illuminate\Support\Facades\DB;

/**
 * Lets go of what an unpaid order holds: the pieces put aside for it and its voucher money (MA-211, MA-359). The customer
 * ordered the same things again, the payment was refused, or the time to pay ran out (ExpireUnpaidOrders).
 * An order Kasia confirms herself is closed as unpaid; money that comes later still counts (ConfirmManualPayment).
 * An order an operator takes keeps its status: the operator's own word settles it. A paid order is left alone.
 */
class CloseUnpaidOrder
{
    public function __construct(
        private ReleaseOrderStock $releaseStock,
        private RestoreVoucherBalance $restoreVouchers,
        private SendRestockNotices $sendRestockNotices,
    ) {}

    /**
     * @param  bool  $onlyOverdue  close it only if it still waits past payment_due_at
     * @return bool whether this call closed the order
     */
    public function __invoke(Order $order, bool $onlyOverdue = false): bool
    {
        $back = DB::transaction(function () use ($order, $onlyOverdue) {
            // The same order of locks as MarkOrderPaid: the order, the variants, the vouchers.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);

            if ($order->payment_status === PaymentStatus::Paid || ($onlyOverdue && ! $order->isOverdue())) {
                return null;
            }

            $back = ($this->releaseStock)($order);
            $this->restoreVouchers->abandoned($order);

            if ($order->payment_method->isManual()) {
                $order->update(['payment_status' => PaymentStatus::Failed]);
            }

            return $back;
        });

        if ($back === null) {
            return false;
        }

        // Whoever asked to hear when a sold-out size is back hears it now (MA-266).
        ProductVariant::query()->findMany($back)->each(fn (ProductVariant $variant) => rescue(fn () => ($this->sendRestockNotices)($variant)));

        return true;
    }
}
