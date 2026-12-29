<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Models\ProductVariant;
use Illuminate\Support\Facades\DB;
use LogicException;

/**
 * Gives back pieces ReserveStock put aside (MA-359): the money came, so DecrementStock takes them for good, or it did not
 * and they are for sale again. The caller makes sure an order gives its pieces back only once.
 */
class ReleaseStock
{
    /**
     * @return bool whether the size was sold out for customers and can be bought again now
     */
    public function __invoke(int $variantId, int $quantity): bool
    {
        throw_if(DB::transactionLevel() === 0, LogicException::class, 'ReleaseStock must run inside the order transaction.');

        $variant = ProductVariant::query()->lockForUpdate()->find($variantId);

        // The size was removed from the shop meanwhile, together with its reservations.
        if ($variant === null) {
            return false;
        }

        $wasOffShelf = ! $variant->isInStock();
        $variant->forceFill(['reserved' => max(0, $variant->reserved - $quantity)])->save();

        return $wasOffShelf && $variant->isInStock();
    }
}
