<?php

namespace App\Modules\Checkout\Support;

use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Models\Order;
use App\Modules\Settings\Settings;

/**
 * What the customer needs to send the money herself: the same for the confirmation page, a workshop, a custom order's
 * payment and the mails (MA-359). A BLIK to phone needs the number, a bank transfer the account; both the amount and the
 * order's number as the title. Values come from the panel; an empty one is left out.
 */
class TransferDetails
{
    public function __construct(private Settings $settings) {}

    /**
     * @return array<string, array{shown: string, copy: string}> keyed by the label in checkout::checkout; empty for
     *                                                           an order an operator takes
     */
    public function for(Order $order): array
    {
        if (! $order->payment_method->isManual()) {
            return [];
        }

        $byPhone = $order->payment_method === PaymentMethod::PhoneTransfer;
        $target = (string) $this->settings->get($byPhone ? 'blik_phone' : 'company_bank_account');
        $recipient = (string) $this->settings->get('company_name');
        $due = $order->amountDue();

        return array_filter([
            'transfer_phone' => $byPhone ? ['shown' => $target, 'copy' => str_replace(' ', '', $target)] : null,
            'transfer_amount' => ['shown' => $order->money($due), 'copy' => number_format($due / 100, 2, ',', '')],
            'transfer_title' => ['shown' => $order->number, 'copy' => $order->number],
            'transfer_account' => $byPhone ? null : ['shown' => $target, 'copy' => str_replace(' ', '', $target)],
            'transfer_recipient' => ['shown' => $recipient, 'copy' => $recipient],
        ], fn (?array $detail) => $detail !== null && $detail['copy'] !== '');
    }
}
