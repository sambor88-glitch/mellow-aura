<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Models\Order;
use Illuminate\Support\Facades\DB;

/**
 * The customer picked the other way to send the money herself, before it came in (MA-359): the same order, number and
 * time to pay, so money sent either way still matches it. Changes nothing on a paid, closed or operator's order.
 */
class ChangeManualMethod
{
    /** Whether this call changed the method. */
    public function __invoke(Order $order, PaymentMethod $method): bool
    {
        return DB::transaction(function () use ($order, $method) {
            $current = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! $method->isManual() || ! $current->payment_method->isManual() || $current->payment_method === $method
                || $current->payment_status !== PaymentStatus::Pending) {
                return false;
            }

            $current->update(['payment_method' => $method]);
            $order->setRawAttributes($current->getAttributes(), true);

            return true;
        });
    }
}
