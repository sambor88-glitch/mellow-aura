<?php

namespace App\Modules\SalesLimit\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * How much may be sold in a quarter without a registered business, from the given day until the next limit starts.
 *
 * @property CarbonImmutable $valid_from the first day of a quarter
 * @property int $amount grosze
 */
#[Fillable(['valid_from', 'amount'])]
class SalesLimit extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['valid_from' => 'immutable_date', 'amount' => 'integer'];
    }
}
