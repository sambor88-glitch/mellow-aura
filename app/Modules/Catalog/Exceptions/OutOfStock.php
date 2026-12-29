<?php

namespace App\Modules\Catalog\Exceptions;

use RuntimeException;

/** Fewer pieces of a size are free than an order wants to put aside (ReserveStock). */
class OutOfStock extends RuntimeException
{
    public function __construct(public readonly int $variantId)
    {
        parent::__construct('Not enough pieces of variant '.$variantId.' to reserve.');
    }
}
