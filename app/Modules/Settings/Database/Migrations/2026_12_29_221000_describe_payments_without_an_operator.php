<?php

use App\Modules\Settings\Models\Setting;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Texts from the first seeding that stopped being true (MA-359): BLIK goes to Kasia's phone, no operator takes cards,
     * and orders are picked up at the seller's address, not at the studio. Only the FAQ answer about BLIK, and the pickup
     * label nobody has changed.
     */
    public function up(): void
    {
        $faq = Setting::query()->where('key', 'faq_items')->first();

        $faq?->update(['value' => array_map(
            fn (mixed $item) => is_array($item) && ($item['question'] ?? null) === 'Czy mogę zapłacić BLIK-iem?' && str_contains((string) ($item['answer'] ?? ''), 'Przelewy24')
                ? [...$item, 'answer' => 'Tak, BLIK-iem na telefon. Po złożeniu zamówienia dostajesz numer, kwotę i tytuł, a wpłatę zlecasz w aplikacji swojego banku. Możesz też zapłacić zwykłym przelewem. Potwierdzam wpłatę mailem.']
                : $item,
            (array) $faq->value,
        )]);

        $shipping = Setting::query()->where('key', 'shipping_methods')->first();

        $shipping?->update(['value' => array_map(
            fn (mixed $method) => is_array($method) && ($method['label'] ?? null) === 'Odbiór w pracowni' ? [...$method, 'label' => 'Odbiór osobisty'] : $method,
            (array) $shipping->value,
        )]);
    }

    public function down(): void
    {
        // The old answer promised payments the shop no longer takes, so it does not come back.
    }
};
