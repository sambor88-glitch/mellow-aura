<?php

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Modules\Checkout\Enums\ComplaintStatus;
use App\Modules\Checkout\Enums\OrderStatus;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Models\Complaint;
use App\Modules\Checkout\Models\Order;
use App\Modules\Content\Mail\ContactMessageReceived;
use App\Modules\CustomOrders\Enums\BriefKind;
use App\Modules\CustomOrders\Enums\CustomOrderStatus;
use App\Modules\CustomOrders\Models\CustomOrderRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Queue\Failed\FailedJobProviderInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * The panel menu in four groups, with a number next to what waits, and hidden under „Menu” on a phone (MA-249).
 */
class PanelMenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    public function test_the_owner_sees_four_groups_in_order(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/panel/zamowienia')
            ->assertOk()
            ->assertSeeInOrder([
                'Na dziś',
                'Sprzedaż', 'Zamówienia', 'Zamówienia indywidualne', 'Klienci', 'Odstąpienia', 'Reklamacje', 'Limit sprzedaży',
                'Oferta', 'Produkty', 'Kategorie', 'Kubek z napisem', 'Prezenty i zestawy', 'Warsztaty', 'Wypały', 'Usługi',
                'Strona', 'Treści', 'Zdjęcia stron', 'Google', 'Maile', 'Certyfikat unikatu',
                'Ustawienia', 'Ustawienia', 'Powiadomienia', 'Konta', 'Niewysłane maile',
            ]);
    }

    public function test_the_firing_batches_and_price_list_are_one_section_with_two_tabs(): void
    {
        $owner = User::factory()->create();
        $menu = fn (string $page) => str($this->actingAs($owner)->get($page)->assertOk()->getContent())->betweenFirst('id="panel-menu"', '</nav>');

        foreach (['/panel/wypaly', '/panel/wypaly/zgloszenia'] as $page) {
            $this->assertStringNotContainsString('Zgłoszenia do wypału', (string) $menu($page));
            $this->assertMatchesRegularExpression('/aria-current="page"[^>]*>Wypały<\/a>/', (string) $menu($page));
        }

        $this->get('/panel/wypaly')->assertSeeInOrder(['Zgłoszenia', 'Cennik i dzień wsadu']);
        $this->get('/panel/wypaly/zgloszenia')->assertSee('Cennik i dzień wsadu');
    }

    public function test_the_four_sections_count_what_waits(): void
    {
        config(['queue.default' => 'database']);
        $this->order(OrderStatus::InProgress);
        $this->order(OrderStatus::InProgress);
        $this->order(OrderStatus::Shipped);
        $this->order(OrderStatus::InProgress, PaymentStatus::Pending);
        $this->idea(CustomOrderStatus::New);
        $this->idea(CustomOrderStatus::Quoting);
        $this->complaint(ComplaintStatus::Open);
        $this->complaint(ComplaintStatus::Answered);
        $this->failedMail();

        $this->actingAs(User::factory()->create())
            ->get('/panel/zamowienia')
            ->assertSee(', 2 do wysłania', false)
            ->assertSee(', 1 nowe', false)
            ->assertSee(', 1 bez odpowiedzi', false)
            ->assertSee(', 1 do ponowienia', false)
            // The phone's „Menu” adds them up.
            ->assertSee(', 5 spraw czeka', false);
    }

    public function test_nothing_waiting_shows_no_number(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/panel/zamowienia')
            ->assertDontSee('do wysłania</span>', false)
            ->assertDontSee('spraw czeka')
            ->assertDontSee('sprawa czeka');
    }

    public function test_a_helper_sees_only_the_orders_and_her_notifications(): void
    {
        $this->order(OrderStatus::InProgress);
        $this->idea(CustomOrderStatus::New);

        $response = $this->actingAs(User::factory()->helper()->create())->get('/panel/zamowienia')->assertOk();
        $menu = (string) str($response->getContent())->betweenFirst('id="panel-menu"', '</nav>');

        $this->assertStringContainsString('Sprzedaż', $menu);
        $this->assertStringContainsString('Zamówienia', $menu);
        $this->assertStringContainsString(', 1 do wysłania', $menu);
        foreach (['Oferta', 'Strona', 'Zamówienia indywidualne', 'Klienci', 'Konta', 'Niewysłane maile', 'nowe'] as $hidden) {
            $this->assertStringNotContainsString($hidden, $menu);
        }
        // Her own phone's notifications are the one setting she has (MA-345).
        $this->assertStringContainsString('>Powiadomienia</a>', $menu);
        $this->assertStringNotContainsString('href="'.route('admin.settings.edit').'"', $menu);
        // Only what the helper can open counts on the phone's „Menu”.
        $response->assertSee(', 1 sprawa czeka', false);
    }

    public function test_on_a_phone_the_menu_hides_under_a_button_that_names_the_screen(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/panel/zamowienia')
            ->assertSee('aria-controls="panel-menu"', false)
            ->assertSee('aria-expanded="false"', false)
            ->assertSee('x-bind:aria-expanded="menu.toString()"', false)
            ->assertSee('id="panel-menu"', false)
            ->assertSee("x-bind:class=\"{ 'max-md:hidden': ! menu }\"", false)
            ->assertSee('<span aria-hidden="true" class="line-clamp-2 min-w-0 flex-1 font-serif text-[20px] leading-[1.1] font-light text-balance md:hidden">Zamówienia</span>', false);
    }

    public function test_the_login_page_has_no_menu(): void
    {
        $this->get('/panel/logowanie')
            ->assertOk()
            ->assertDontSee('id="panel-menu"', false)
            ->assertDontSee('aria-controls="panel-menu"', false);
    }

    private function order(OrderStatus $status, PaymentStatus $payment = PaymentStatus::Paid): Order
    {
        $order = Order::create([
            'status' => $status, 'name' => 'Anna Nowak', 'email' => 'ania@example.com', 'phone' => '600100200',
            'shipping_method' => 'parcel_locker', 'locker_code' => 'KRA01M', 'shipping_gross' => 1600, 'total_gross' => 25500,
            'payment_method' => PaymentMethod::Blik, 'payment_status' => $payment, 'paid_at' => $payment === PaymentStatus::Paid ? now() : null,
        ]);
        $order->update(['number' => 'MA-2026-'.(1000 + $order->id)]);

        return $order;
    }

    private function idea(CustomOrderStatus $status): CustomOrderRequest
    {
        return CustomOrderRequest::query()->create([
            'name' => 'Anna Nowak', 'email' => 'ania@example.com', 'kind' => BriefKind::Mugs,
            'description' => 'Kubki dla świadków', 'status' => $status,
        ]);
    }

    private function complaint(ComplaintStatus $status): Complaint
    {
        return Complaint::query()->create([
            'order_number' => 'MA-2026-1001', 'name' => 'Anna Nowak', 'email' => 'ania@example.com', 'received_on' => today(),
            'description' => 'Pęknięta miska', 'status' => $status,
        ]);
    }

    /** A real queued mail moved to the failed jobs, as the worker leaves it after the last attempt. */
    private function failedMail(): void
    {
        Mail::to('kasia@example.com')->send(new ContactMessageReceived('Ola', 'ola@example.com', null, 'Dzień dobry'));
        $job = DB::table('jobs')->latest('id')->first();
        DB::table('jobs')->where('id', $job->id)->delete();
        app(FailedJobProviderInterface::class)->log('database', 'default', $job->payload, new RuntimeException('Serwer poczty nie odpowiada'));
    }
}
