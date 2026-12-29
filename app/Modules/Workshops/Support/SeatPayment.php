<?php

namespace App\Modules\Workshops\Support;

use App\Modules\Checkout\Actions\PlaceOrder;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Settings\Settings;
use App\Modules\Workshops\Models\WorkshopDate;
use Carbon\CarbonImmutable;

/**
 * How a seat on a date can be paid for, and until when it waits for money the customer sends herself (MA-359).
 *
 * With an operator: BLIK, card and Przelewy24, never a bank transfer, and the seat waits WorkshopBooking::HOLD_MINUTES.
 * Without one: BLIK to Kasia's phone, which comes at once, and a bank transfer only while the date is far enough for it
 * to arrive. A date can then have no way to pay at all: near, with no number for BLIK in the panel.
 */
class SeatPayment
{
    /** A BLIK to phone arrives in seconds, so a day is enough to send it and for Kasia to see it. */
    public const PHONE_HOLD_HOURS = 24;

    /** A bank transfer takes a day or two, more over a weekend. */
    public const TRANSFER_DAYS_BEFORE = 4;

    public function __construct(private Settings $settings) {}

    /**
     * For a date, or without one for a date far enough for any of them.
     *
     * @return list<PaymentMethod>
     */
    public function methods(?WorkshopDate $date = null): array
    {
        $transferArrives = ! PaymentMethod::online() && ($date === null || $date->starts_at->gte(now()->addDays(self::TRANSFER_DAYS_BEFORE)));

        return array_values(array_filter(PaymentMethod::for('PLN'),
            fn (PaymentMethod $method) => $method !== PaymentMethod::BankTransfer || $transferArrives));
    }

    /**
     * When the seats go back unless the money is in, never later than the start; null for a payment an operator takes.
     */
    public function dueAt(WorkshopDate $date, PaymentMethod $method): ?CarbonImmutable
    {
        $due = match ($method) {
            PaymentMethod::PhoneTransfer => CarbonImmutable::now()->addHours(self::PHONE_HOLD_HOURS),
            // The same time any order in the shop has for a transfer.
            PaymentMethod::BankTransfer => CarbonImmutable::now()->addDays((int) ($this->settings->get('payment_due_days') ?: PlaceOrder::DUE_DAYS)),
            default => null,
        };

        return $due?->min($date->starts_at);
    }
}
