<?php

namespace App\Modules\SalesLimit\Http\Requests\Admin;

use App\Modules\Shared\Support\Money;

/**
 * An amount in złoty the way Kasia types it: „350”, „1 250,50” or „80 zł”.
 */
trait ReadsAmount
{
    private const AMOUNT = ['required', 'string', 'regex:/^\d{1,6}([.,]\d{1,2})?$/', 'not_regex:/^0+([.,]0*)?$/'];

    public function grosze(): int
    {
        return Money::parse($this->validated('amount'));
    }

    private function tidyAmount(): void
    {
        if (is_string($amount = $this->input('amount'))) {
            $this->merge(['amount' => preg_replace('/\s+|zł/u', '', $amount)]);
        }
    }

    /**
     * @return array<string, string>
     */
    private function amountMessages(string $required): array
    {
        $format = 'Wpisz kwotę cyframi, np. 350 albo 79,90';

        return [
            'amount.required' => $required,
            'amount.string' => $format,
            'amount.regex' => $format,
            'amount.not_regex' => 'Wpisz kwotę większą od zera',
        ];
    }
}
