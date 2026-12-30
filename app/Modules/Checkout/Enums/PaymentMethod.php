<?php

namespace App\Modules\Checkout\Enums;

use App\Modules\Settings\Settings;

enum PaymentMethod: string
{
    case Blik = 'blik';
    case OnlineTransfer = 'online_transfer';
    case Card = 'card';
    case BankTransfer = 'bank_transfer';

    /** BLIK sent to Kasia's phone number from the customer's banking app (MA-359). No operator takes part in it. */
    case PhoneTransfer = 'blik_phone';

    /** A workshop booked with a voucher code (MA-137): nothing to pay, so it is never listed in for(). */
    case Voucher = 'voucher';

    /**
     * The ways to pay in a currency, in the order the checkout lists them (MA-105: BLIK, card, online transfer,
     * bank transfer last). BLIK takes only złoty, and a bank transfer goes to Kasia's złoty account; which
     * account takes euro is still open (MA-124).
     *
     * Without an operator (services.przelewy24.enabled, MA-359) only the ways Kasia confirms herself are left: BLIK to her
     * phone, once its number is in the panel, and a bank transfer, once the account is there. Neither takes euro, so an
     * English page has none; the checkout then says that ordering is not open yet.
     *
     * @return list<self>
     */
    public static function for(string $currency): array
    {
        if (! self::online()) {
            $settings = app(Settings::class);

            return $currency !== 'PLN' ? [] : [
                ...(filled($settings->get('blik_phone')) ? [self::PhoneTransfer] : []),
                ...(filled($settings->get('company_bank_account')) ? [self::BankTransfer] : []),
            ];
        }

        return match ($currency) {
            'PLN' => [self::Blik, self::Card, self::OnlineTransfer, self::BankTransfer],
            'EUR' => [self::Card, self::OnlineTransfer],
            default => [],
        };
    }

    /** Whether an operator takes payments. Kasia sells without a registered business, so by default none does (MA-359). */
    public static function online(): bool
    {
        return (bool) config('services.przelewy24.enabled');
    }

    /**
     * The ways nobody but Kasia confirms: she sees the money on her account and marks the order paid in the panel.
     *
     * @return list<self>
     */
    public static function manual(): array
    {
        return [self::BankTransfer, self::PhoneTransfer];
    }

    public function isManual(): bool
    {
        return in_array($this, self::manual(), true);
    }

    /** What the customer reads at checkout, in the language of the page. The panel keeps label(). */
    public function title(): string
    {
        return __('checkout::payment.'.$this->value)[0];
    }

    public function hint(): string
    {
        return __('checkout::payment.'.$this->value)[1];
    }

    /** The name in the panel and in the e-mails to Kasia. */
    public function label(): string
    {
        return match ($this) {
            self::Blik => 'BLIK',
            self::OnlineTransfer => 'Przelewy24',
            self::Card => 'Karta',
            self::BankTransfer => 'Przelew tradycyjny',
            self::PhoneTransfer => 'BLIK na telefon',
            self::Voucher => 'Voucher',
        };
    }
}
