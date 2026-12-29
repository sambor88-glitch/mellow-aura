<?php

namespace Tests\Feature\Settings;

use App\Modules\Settings\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaymentsWithoutOperatorMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_texts_that_stopped_being_true_change(): void
    {
        Setting::create(['key' => 'faq_items', 'value' => [
            ['question' => 'Czy mogę zapłacić BLIK-iem?', 'answer' => 'Tak. Poza tym: Przelewy24, karta i zwykły przelew.'],
            ['question' => 'Inne pytanie', 'answer' => 'Moja odpowiedź.'],
        ]]);
        Setting::create(['key' => 'shipping_methods', 'value' => [
            ['code' => 'studio_pickup', 'label' => 'Odbiór w pracowni', 'price_gross' => 0],
            ['code' => 'courier', 'label' => 'Mój kurier', 'price_gross' => 2200],
        ]]);

        (require base_path('app/Modules/Settings/Database/Migrations/2026_12_29_221000_describe_payments_without_an_operator.php'))->up();

        $faq = Setting::find('faq_items')->value;
        $this->assertStringContainsString('BLIK-iem na telefon', $faq[0]['answer']);
        $this->assertStringNotContainsString('Przelewy24', $faq[0]['answer']);
        $this->assertSame('Moja odpowiedź.', $faq[1]['answer']);
        $this->assertSame(['Odbiór osobisty', 'Mój kurier'], array_column(Setting::find('shipping_methods')->value, 'label'));
    }
}
