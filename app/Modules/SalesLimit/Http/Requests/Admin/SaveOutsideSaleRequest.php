<?php

namespace App\Modules\SalesLimit\Http\Requests\Admin;

use App\Modules\SalesLimit\Models\OutsideSale;
use App\Modules\SalesLimit\Support\Quarter;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A sale outside the shop, new or corrected. Each row of the list has its own error bag, so a mistake opens only that row.
 */
class SaveOutsideSaleRequest extends FormRequest
{
    use ReadsAmount;

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'sold_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.Quarter::FIRST_DAY, 'before_or_equal:'.now(Quarter::TIMEZONE)->toDateString()],
            'amount' => self::AMOUNT,
            'description' => ['required', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $date = 'Wybierz dzień sprzedaży — od niego zależy, do którego kwartału trafi kwota';

        return [
            'sold_on.required' => $date,
            'sold_on.date_format' => $date,
            'sold_on.after_or_equal' => 'Limit liczy się od 1 stycznia 2026 — wcześniejszej sprzedaży nie dopisuj',
            'sold_on.before_or_equal' => 'Ta data jest w przyszłości — dopisz sprzedaż, gdy już będzie',
            'description.required' => 'Napisz krótko, co to było — np. „warsztat, gotówka”',
            'description.string' => 'Napisz krótko, co to było — np. „warsztat, gotówka”',
            'description.max' => 'Opis zmieszczę do :max znaków — skróć go trochę',
            ...$this->amountMessages('Wpisz kwotę, którą dostałaś'),
        ];
    }

    /**
     * @return array{sold_on: string, amount: int, description: string}
     */
    public function sale(): array
    {
        return ['sold_on' => $this->validated('sold_on'), 'amount' => $this->grosze(), 'description' => $this->validated('description')];
    }

    protected function prepareForValidation(): void
    {
        $sale = $this->route('sale');
        $this->errorBag = $sale instanceof OutsideSale ? 'sale'.$sale->id : 'sale';
        $this->tidyAmount();
    }

    protected function getRedirectUrl(): string
    {
        $sale = $this->route('sale');
        $quarter = $sale instanceof OutsideSale ? Quarter::of($sale->sold_on) : Quarter::fromKey($this->input('kwartal'));

        return route('admin.sales-limit.index', $quarter->isCurrent() ? [] : ['kwartal' => $quarter->key()])
            .($sale instanceof OutsideSale ? '#sprzedaz-'.$sale->id : '#nowa-sprzedaz');
    }
}
