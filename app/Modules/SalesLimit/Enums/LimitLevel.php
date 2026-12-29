<?php

namespace App\Modules\SalesLimit\Enums;

/**
 * How close a quarter's sales are to the limit: the warnings start at 80% and at 100%.
 */
enum LimitLevel: int
{
    case Safe = 0;
    case Near = 80;
    case Reached = 100;

    /** Counted in whole grosze, so 79.99% is never rounded up to a warning. */
    public static function for(int $total, int $limit): self
    {
        return match (true) {
            $total * 100 >= $limit * self::Reached->value => self::Reached,
            $total * 100 >= $limit * self::Near->value => self::Near,
            default => self::Safe,
        };
    }
}
