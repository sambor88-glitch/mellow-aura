<?php

namespace App\Modules\Payments\Gateways;

use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Events\OrderPlaced;
use App\Modules\Checkout\Models\Order;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Enums\PaymentState;
use App\Modules\Payments\Support\StartedPayment;

/**
 * No operator at all (MA-359): Kasia sells without a registered business, so the customer sends the money herself, by BLIK
 * to a phone number or by bank transfer, and Kasia confirms it in the panel (ConfirmManualPayment). Unlike TestGateway it
 * runs in production and never marks anything as paid.
 */
class ManualGateway implements PaymentGateway
{
    public function start(Order $order, ?string $blikCode): StartedPayment
    {
        // A form left open from before the operator was switched off can still ask for a card or a BLIK code.
        if (! $order->payment_method->isManual()) {
            return StartedPayment::rejected(__('payments::gateway.unsupported'));
        }

        OrderPlaced::dispatch($order);

        return StartedPayment::done();
    }

    public function chargeBlik(Order $order, string $blikCode): StartedPayment
    {
        return StartedPayment::rejected(__('payments::gateway.unsupported'));
    }

    public function resume(Order $order): StartedPayment
    {
        return StartedPayment::rejected(__('payments::gateway.unsupported'));
    }

    public function takesBlikCode(): bool
    {
        return false;
    }

    public function state(Order $order): PaymentState
    {
        return match ($order->payment_status) {
            PaymentStatus::Paid => PaymentState::Succeeded,
            PaymentStatus::Failed => PaymentState::Failed,
            default => PaymentState::Pending,
        };
    }
}
