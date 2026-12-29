<?php

namespace App\Modules\Catalog\Actions;

use App\Modules\Catalog\Enums\VariantKind;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductTranslation;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Shared\Support\FocalPoint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Saves a product from the panel together with its sizes, the photo of each size, photo descriptions and focal points. A changed price lands
 * in price_history (the variant model records it), a size missing from the form is removed, and a new
 * product goes to the top of the list. The address (slug) is set once and survives renaming.
 *
 * Prices in other currencies ride along the same way, each with its own history — or, for a product whose euro
 * prices follow the NBP rate, come from ConvertEuroPrices.
 *
 * So do the other shelves it shows on („Pokaż też w”, MA-351), when the form sends them.
 *
 * Its other languages ride along: a product with an English name gets an English row (and its own English
 * address, also set once); an emptied English name removes the row, and the product leaves /en/.
 *
 * A size that was sold out and comes back on the shelf tells the people waiting for it (SendRestockNotices, MA-266),
 * once the whole save is in.
 */
class SaveProduct
{
    public function __construct(private ConvertEuroPrices $convertEuroPrices, private SendRestockNotices $sendRestockNotices) {}

    /**
     * @param  array{name: string, piece_name?: ?string, category_id: int, also_in?: list<int>, description: ?string, story?: ?string, seo_description?: ?string, care_note: ?string, food_contact: ?string, deviation: ?string, size_tolerance: ?string, safety_warnings: ?string, google_category: ?int, show_in_google: bool, is_published: bool, is_one_off: bool, is_exact_piece: bool, variant_kind?: ?string, euro_from_rate?: bool, workshop_code?: ?string, dimensions: array<string, string>, occasions: list<string>, recipients: list<string>, variants: list<array{id: ?int, label: string, labels?: array<string, string>, price_gross: int, compare_at_price: ?int, prices?: array<string, array{amount: ?int, compare_at: ?int}>, stock: ?int, sent_by_post?: bool, voucher_seats?: ?int, media_id?: ?int, is_hidden?: bool}>, photo_alts?: array<int, string>, photo_focus?: array<int, array{x: int, y: int}>, translations?: array<string, array<string, ?string>>}  $data
     */
    public function __invoke(?Product $product, array $data): Product
    {
        $restocked = [];

        $product = DB::transaction(function () use ($product, $data, &$restocked) {
            $attributes = [
                'name' => $data['name'],
                'piece_name' => $data['piece_name'] ?? null,
                'category_id' => $data['category_id'],
                'description' => $data['description'],
                'story' => $data['story'] ?? null,
                // Empty means the page composes it from the description.
                'seo_description' => $data['seo_description'] ?? null,
                'care_note' => $data['care_note'],
                'food_contact' => $data['food_contact'],
                'deviation' => $data['deviation'],
                'size_tolerance' => $data['size_tolerance'],
                'safety_warnings' => $data['safety_warnings'],
                'google_category' => $data['google_category'],
                'show_in_google' => $data['show_in_google'],
                'is_published' => $data['is_published'],
                'is_one_off' => $data['is_one_off'],
                'is_exact_piece' => $data['is_exact_piece'],
                'variant_kind' => $data['variant_kind'] ?? $product?->variant_kind ?? VariantKind::Options,
                'euro_from_rate' => $data['euro_from_rate'] ?? false,
                // The workshop a voucher books; empty for an amount voucher and for everything else.
                'workshop_code' => $data['workshop_code'] ?? null,
                'dimensions' => $data['dimensions'] ?: null,
                'occasions' => $data['occasions'],
                'recipients' => $data['recipients'],
            ];

            if ($product === null) {
                // Everyone moves one place down, because the column takes no negative numbers.
                // toBase() leaves updated_at alone: the other products did not change.
                Product::query()->toBase()->increment('sort_order');

                $product = Product::create([
                    ...$attributes,
                    'slug' => $this->uniqueSlug($data['name']),
                    'sort_order' => 0,
                ]);
            } else {
                $product->update($attributes);
            }

            // „Pokaż też w” (MA-351), when the form had the list.
            if (array_key_exists('also_in', $data)) {
                $product->alsoInCategories()->sync($data['also_in']);
            }

            // A size may point only at a photo of this product; anything else falls back to the first photo.
            $photoIds = $product->getMedia('images')->modelKeys();
            $existing = $product->variants()->get()->keyBy('id');
            $kept = [];

            foreach ($data['variants'] as $row) {
                $values = ['label' => $row['label'], 'price_gross' => $row['price_gross'], 'compare_at_price' => $row['compare_at_price'] ?? null, 'stock' => $row['stock'], 'sent_by_post' => $row['sent_by_post'] ?? false, 'voucher_seats' => $row['voucher_seats'] ?? null, 'media_id' => in_array($row['media_id'] ?? null, $photoIds, true) ? $row['media_id'] : null, 'is_hidden' => $row['is_hidden'] ?? false];
                $variant = $row['id'] === null ? null : $existing->get($row['id']);

                if ($variant !== null) {
                    // Back on show counts as back on the shelf: a hidden size takes no sign-ups, but may have kept old ones.
                    $wasOffShelf = ! $variant->isInStock() || $variant->is_hidden;
                    $variant->update($values);

                    if ($wasOffShelf && $variant->isInStock() && ! $variant->is_hidden) {
                        $restocked[] = $variant;
                    }
                } else {
                    $variant = $product->variants()->create($values);
                }

                $kept[] = $variant->id;
                $this->saveVariantLabels($variant, $row['labels'] ?? []);
                // Euro prices that follow the NBP rate are counted below, not typed in.
                $this->savePrices($variant, $product->euro_from_rate ? [] : $row['prices'] ?? []);
            }

            $product->variants()->whereKeyNot($kept)->delete();

            if ($product->euro_from_rate) {
                ($this->convertEuroPrices)($product);
            }

            foreach ($data['translations'] ?? [] as $locale => $fields) {
                $this->saveTranslation($product, $locale, $fields);
            }

            $alts = $data['photo_alts'] ?? [];
            $focus = $data['photo_focus'] ?? [];

            foreach ($alts || $focus ? $product->getMedia('images') : [] as $photo) {
                if (array_key_exists($photo->id, $alts)) {
                    // Without a description the page describes the photo with the product name.
                    $alts[$photo->id] === ''
                        ? $photo->forgetCustomProperty('alt')
                        : $photo->setCustomProperty('alt', $alts[$photo->id]);
                }

                if (array_key_exists($photo->id, $focus)) {
                    FocalPoint::set($photo, $focus[$photo->id]);
                }

                if ($photo->isDirty()) {
                    $photo->save();
                }
            }

            return $product;
        });

        foreach ($restocked as $variant) {
            ($this->sendRestockNotices)($variant);
        }

        return $product;
    }

    /**
     * @param  array<string, ?string>  $fields
     */
    private function saveTranslation(Product $product, string $locale, array $fields): void
    {
        $existing = $product->translations()->where('locale', $locale)->first();

        if (blank($fields['name'] ?? null)) {
            $existing?->delete();

            return;
        }

        $product->translations()->updateOrCreate(['locale' => $locale], [
            ...$fields,
            'slug' => $existing?->slug ?? $this->uniqueTranslationSlug($fields['name'], $locale),
        ]);
    }

    /**
     * @param  array<string, string>  $labels  locale => label; an empty label removes that language's row
     */
    private function saveVariantLabels(ProductVariant $variant, array $labels): void
    {
        foreach ($labels as $locale => $label) {
            $label === ''
                ? $variant->translations()->where('locale', $locale)->delete()
                : $variant->translations()->updateOrCreate(['locale' => $locale], ['label' => $label]);
        }
    }

    /**
     * Prices in other currencies. A changed amount lands in price_history under its currency (the Price model
     * records it); an emptied one removes the row, and the size leaves the shop in that currency.
     *
     * @param  array<string, array{amount: ?int, compare_at: ?int}>  $prices  currency => amounts in its smallest unit
     */
    private function savePrices(ProductVariant $variant, array $prices): void
    {
        foreach ($prices as $currency => $price) {
            if ($price['amount'] === null) {
                $variant->prices()->where('currency', $currency)->delete();

                continue;
            }

            $row = $variant->prices()->firstOrNew(['currency' => $currency]);
            $row->fill(['amount_minor' => $price['amount'], 'compare_at_minor' => $price['compare_at']])->save();
        }
    }

    private function uniqueTranslationSlug(string $name, string $locale): string
    {
        $base = Str::slug($name) ?: 'product';
        $slug = $base;

        for ($suffix = 2; ProductTranslation::query()->where('locale', $locale)->where('slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'produkt';
        $slug = $base;

        for ($suffix = 2; Product::query()->where('slug', $slug)->exists(); $suffix++) {
            $slug = $base.'-'.$suffix;
        }

        return $slug;
    }
}
