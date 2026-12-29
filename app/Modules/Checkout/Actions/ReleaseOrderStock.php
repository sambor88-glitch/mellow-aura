<?php

namespace App\Modules\Checkout\Actions;

use App\Modules\Catalog\Actions\ReleaseStock;
use App\Modules\Checkout\Models\Order;

/**
 * Gives back the pieces an order holds until its payment (MA-359), once: orders.stock_reserved remembers whether it still
 * holds any. Called with the order's row locked, inside the transaction that pays or closes it.
 */
class ReleaseOrderStock
{
    public function __construct(private ReleaseStock $releaseStock) {}

    /**
     * @return list<int> the variants customers can buy again now, after being sold out
     */
    public function __invoke(Order $order): array
    {
        if (! $order->stock_reserved) {
            return [];
        }

        $back = $order->shelfPieces()->filter(fn (int $quantity, int $variantId) => ($this->releaseStock)($variantId, $quantity))->keys()->all();
        $order->update(['stock_reserved' => false]);

        return $back;
    }
}
