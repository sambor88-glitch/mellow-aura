<?php

namespace App\Modules\SalesLimit\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * A sale the shop knows nothing of: a workshop paid in cash, SumUp, a firing. Typed in by Kasia, without anyone's name.
 *
 * @property CarbonImmutable $sold_on
 * @property int $amount grosze
 * @property string $description
 */
#[Fillable(['sold_on', 'amount', 'description'])]
class OutsideSale extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['sold_on' => 'immutable_date', 'amount' => 'integer'];
    }
}
