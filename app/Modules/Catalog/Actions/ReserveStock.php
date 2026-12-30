<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Exceptions\OutOfStock;
use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Puts pieces aside for an order that waits for money Kasia confirms herself (MA-359), so nobody else orders the same
 * last piece meanwhile. The stock itself stays: DecrementStock takes it off once the payment is in. It runs inside the
 * order's transaction and locks the variant row, so of two orders for one piece the second hears it is gone.
 * A size without stock tracking counts its reservation too, in case Kasia starts counting before the money comes.
 */
class ReserveStock
{
    /**
     * @throws OutOfStock
     */
    public function __invoke(int $variantId, int $quantity): void
    {
        throw_if(DB::transactionLevel() === 0, LogicException::class, 'ReserveStock must run inside the order transaction.');

        $variant = ProductVariant::query()->lockForUpdate()->find($variantId);

        if ($variant === null || ($variant->available() !== null && $variant->available() < $quantity)) {
            throw new OutOfStock($variantId);
        }

        $variant->forceFill(['reserved' => $variant->reserved + $quantity])->save();
    }
}
