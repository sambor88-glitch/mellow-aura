<?php

namespace App\Modules\SalesLimit\Listeners;

use App\Modules\Checkout\Events\OrderPaid;
use App\Modules\SalesLimit\Actions\WarnAboutLimit;
use App\Modules\SalesLimit\Support\Quarter;

/**
 * OrderPaid comes only after the payment is committed, and WarnAboutLimit reports its own errors, so counting the limit
 * can never undo or stop a payment.
 */
class CheckLimitAfterPayment
{
    public function __construct(private WarnAboutLimit $warnAboutLimit) {}

    public function handle(OrderPaid $event): void
    {
        ($this->warnAboutLimit)(Quarter::of($event->order->paid_at ?? now()));
    }
}
