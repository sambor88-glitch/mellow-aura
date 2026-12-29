<?php

namespace App\Modules\Catalog\Models;

use App\Modules\Catalog\Database\Factories\ProductVariantFactory;
use App\Modules\Localization\Support\Locales;
use App\Modules\Shared\Models\Concerns\HasTranslations;
use App\Modules\Shared\Support\LowestPrice;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

#[Fillable(['product_id', 'label', 'price_gross', 'compare_at_price', 'stock', 'sent_by_post', 'voucher_seats', 'media_id', 'is_hidden'])]
class ProductVariant extends Model
{
    /** @use HasFactory<ProductVariantFactory> */
    use HasFactory, HasTranslations;

    /** Read in the language of the page; the Polish label lives in the column itself. */
    protected array $translatable = ['label'];

    /**
     * Every price a variant has had lands in price_history, so a crossed-out price
     * can show the lowest price from the 30 days before the discount.
     */
    protected static function booted(): void
    {
        static::created(fn (ProductVariant $variant) => $variant->recordPrice());

        static::updated(function (ProductVariant $variant) {
            if ($variant->wasChanged('price_gross')) {
                $variant->recordPrice();
            }
        });
    }

    /**
     * The lowest and highest price on the shelf in grosze, or null when nothing is for sale.
     *
     * @return array{int, int}|null
     */
    public static function priceRange(): ?array
    {
        $prices = static::query()->visible()->inStock()->whereRelation('product', 'is_published', true)
            ->toBase()
            ->selectRaw('min(price_gross) as lowest, max(price_gross) as highest')
            ->first();

        return $prices?->lowest === null ? null : [(int) $prices->lowest, (int) $prices->highest];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Prices in currencies other than złoty; the złoty price is price_gross.
     *
     * @return HasMany<Price, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(Price::class);
    }

    /**
     * The price of one piece in a currency's smallest unit (grosze, cents) — the currency of the page unless
     * named. Null when the variant is not for sale in that currency.
     */
    public function price(?string $currency = null): ?int
    {
        $currency ??= Locales::currency();

        return $currency === Locales::defaultCurrency() ? $this->price_gross : $this->priceIn($currency)?->amount_minor;
    }

    /** The crossed-out price in the same currency, or null without one. */
    public function compareAtPrice(?string $currency = null): ?int
    {
        $currency ??= Locales::currency();

        return $currency === Locales::defaultCurrency() ? $this->compare_at_price : $this->priceIn($currency)?->compare_at_minor;
    }

    /**
     * People waiting for this size to come back (MA-266).
     *
     * @return HasMany<StockNotification, $this>
     */
    public function stockNotifications(): HasMany
    {
        return $this->hasMany(StockNotification::class);
    }

    /**
     * @return HasMany<PriceHistory, $this>
     */
    public function priceHistory(): HasMany
    {
        return $this->hasMany(PriceHistory::class);
    }

    /**
     * How many pieces a customer can buy now: what is on the shelf less what waits for a payment in someone else's
     * order (MA-359). Null without stock tracking. The panel shows stock itself.
     */
    public function available(): ?int
    {
        return $this->stock === null ? null : max(0, $this->stock - (int) $this->reserved);
    }

    public function isInStock(): bool
    {
        return $this->available() !== 0;
    }

    /**
     * The photo that shows this variant — the quote mug with its own lettering — or the product's first photo.
     * Only a photo of its own product counts.
     */
    public function photo(): ?Media
    {
        $photos = $this->product->getMedia('images');

        return ($this->media_id === null ? null : $photos->firstWhere('id', $this->media_id)) ?? $photos->first();
    }

    /**
     * Whether the customer chooses a delivery for this size. A voucher comes as a PDF by e-mail,
     * unless its size is printed and posted; everything else from the shop goes in a parcel.
     */
    public function needsDelivery(): bool
    {
        return ! $this->product->isVoucher() || $this->sent_by_post;
    }

    /**
     * Variants not hidden in the panel (MA-279). A hidden one is off the shop — product page, cards, feeds, cart —
     * but keeps its history, so it can come back.
     *
     * @param  Builder<ProductVariant>  $query
     */
    #[Scope]
    protected function visible(Builder $query): void
    {
        $query->where('is_hidden', false);
    }

    /**
     * Variants with a piece to buy (see available) or without stock tracking.
     *
     * @param  Builder<ProductVariant>  $query
     */
    #[Scope]
    protected function inStock(Builder $query): void
    {
        $query->where(fn (Builder $stock) => $stock->whereNull('stock')->orWhereColumn('stock', '>', 'reserved'));
    }

    /**
     * Variants for sale in a currency — the currency of the page unless named. Every variant has a złoty price.
     *
     * @param  Builder<ProductVariant>  $query
     */
    #[Scope]
    protected function pricedIn(Builder $query, ?string $currency = null): void
    {
        $currency ??= Locales::currency();

        if ($currency !== Locales::defaultCurrency()) {
            $query->whereHas('prices', fn (Builder $prices) => $prices->where('currency', $currency))->with('prices');
        }
    }

    /**
     * The lowest price in effect during the 30 days before the current price took effect
     * (Omnibus), in the same currency. Null when there is no discount or no earlier price to compare with,
     * in which case the crossed-out price must not be shown.
     */
    public function lowestPriceBeforeDiscount(?string $currency = null): ?int
    {
        $currency ??= Locales::currency();
        $price = $this->price($currency);
        $compareAt = $this->compareAtPrice($currency);

        if ($price === null || $compareAt === null || $compareAt <= $price) {
            return null;
        }

        return LowestPrice::beforeCurrent($this->priceHistory()->where('currency', $currency)->orderBy('valid_from')->orderBy('id')->get());
    }

    private function priceIn(string $currency): ?Price
    {
        if (! $this->relationLoaded('prices')) {
            $this->load('prices');
        }

        return $this->prices->firstWhere('currency', $currency);
    }

    private function recordPrice(): void
    {
        $this->priceHistory()->create([
            'currency' => Locales::defaultCurrency(),
            'price_gross' => $this->price_gross,
            'valid_from' => now(),
        ]);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'price_gross' => 'integer',
            'compare_at_price' => 'integer',
            'stock' => 'integer',
            'reserved' => 'integer',
            'sent_by_post' => 'boolean',
            'media_id' => 'integer',
            'is_hidden' => 'boolean',
        ];
    }
}
