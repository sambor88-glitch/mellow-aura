<?php

namespace App\Modules\SalesLimit\Support;

use App\Modules\Checkout\Models\Order;
use App\Modules\SalesLimit\Enums\LimitLevel;
use Illuminate\Support\Collection;

/**
 * What was sold in a quarter against its limit. Every amount is in grosze.
 */
final readonly class QuarterSummary
{
    /**
     * @param  Collection<int, Order>  $uncounted  paid in euro, with no rate to turn them into złoty
     * @param  int  $pending  orders waiting for a BLIK to phone or a bank transfer; only in the current quarter
     * @param  bool  $limitOutdated  the year is newer than the newest limit
     */
    public function __construct(
        public Quarter $quarter,
        public int $limit,
        public int $shop,
        public int $shopOrders,
        public int $outside,
        public Collection $uncounted,
        public int $pending,
        public int $pendingOrders,
        public bool $limitOutdated,
    ) {}

    public function total(): int
    {
        return $this->shop + $this->outside;
    }

    /** Below zero once the limit is exceeded. */
    public function left(): int
    {
        return $this->limit - $this->total();
    }

    public function percent(): int
    {
        return intdiv($this->total() * 100, $this->limit);
    }

    public function level(): LimitLevel
    {
        return LimitLevel::for($this->total(), $this->limit);
    }

    /** By how much the sales go over the limit when every waiting payment arrives; 0 when they don't. */
    public function overWithPending(): int
    {
        return max(0, $this->total() + $this->pending - $this->limit);
    }
}
