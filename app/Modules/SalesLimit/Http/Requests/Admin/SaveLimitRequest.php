<?php

namespace App\Modules\SalesLimit\Http\Requests\Admin;

use App\Modules\SalesLimit\Models\SalesLimit;
use App\Modules\SalesLimit\Support\Quarter;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

/**
 * A new limit with the day it starts, or a new amount of a saved one.
 */
class SaveLimitRequest extends FormRequest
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
            'amount' => self::AMOUNT,
            ...($this->route('limit') ? [] : ['valid_from' => ['bail', 'required', 'date_format:Y-m-d', 'after_or_equal:'.Quarter::FIRST_DAY, $this->startsQuarter(...), $this->isFree(...)]]),
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        $date = 'Wybierz dzień, od którego obowiązuje limit, np. 1 stycznia';

        return [
            'valid_from.required' => $date,
            'valid_from.date_format' => $date,
            'valid_from.after_or_equal' => 'Limit na kwartał obowiązuje od 1 stycznia 2026 — wybierz późniejszą datę',
            ...$this->amountMessages('Wpisz limit na cały kwartał'),
        ];
    }

    /** One quarter has one limit, so a limit can only start with a quarter. */
    private function startsQuarter(string $attribute, mixed $value, Closure $fail): void
    {
        if (Quarter::of(CarbonImmutable::parse($value, Quarter::TIMEZONE))->firstDay() !== $value) {
            $fail('Limit zmienia się z początkiem kwartału — wybierz 1 stycznia, 1 kwietnia, 1 lipca albo 1 października');
        }
    }

    private function isFree(string $attribute, mixed $value, Closure $fail): void
    {
        if (SalesLimit::query()->whereDate('valid_from', $value)->exists()) {
            $fail('Limit od tego dnia już jest na liście — popraw jego kwotę');
        }
    }

    protected function prepareForValidation(): void
    {
        $limit = $this->route('limit');
        $this->errorBag = $limit instanceof SalesLimit ? 'limit'.$limit->id : 'limit';
        $this->tidyAmount();
    }

    protected function getRedirectUrl(): string
    {
        $limit = $this->route('limit');

        return route('admin.sales-limit.index').($limit instanceof SalesLimit ? '#limit-'.$limit->id : '#nowy-limit');
    }
}
