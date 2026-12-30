<?php

namespace Tests\Feature\Checkout;

use App\Models\User;
use App\Modules\Catalog\Actions\ReserveStock;
use App\Modules\Catalog\Exceptions\OutOfStock;
use App\Modules\Catalog\Models\Category;
use App\Modules\Catalog\Models\Product;
use App\Modules\Catalog\Models\ProductVariant;
use App\Modules\Checkout\Console\ExpireUnpaidOrdersCommand;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Mail\OrderAwaitingPayment;
use App\Modules\Checkout\Mail\OrderConfirmed;
use App\Modules\Checkout\Mail\OrderExpired;
use App\Modules\Checkout\Models\Order;
use App\Modules\Checkout\Support\SampleOrder;
use App\Modules\Checkout\Support\VoucherCodes;
use App\Modules\Gifts\Actions\ReleaseVoucherHolds;
use App\Modules\Gifts\Models\Voucher;
use App\Modules\Payments\Contracts\PaymentGateway;
use App\Modules\Payments\Gateways\ManualGateway;
use App\Modules\Settings\Models\Setting;
use App\Modules\Settings\Settings;
use App\Modules\Workshops\Enums\BookingStatus;
use App\Modules\Workshops\Models\WorkshopBooking;
use App\Modules\Workshops\Models\WorkshopDate;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * The shop without a payment operator (MA-359): BLIK to Kasia's phone or a bank transfer, pieces put aside until the
 * money is due, and an order that closes by itself when it never comes.
 */
class ManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
        $this->travelTo(now()->setDate(2027, 1, 11)->setTime(12, 0));
        config(['services.przelewy24.enabled' => false]);
        Setting::create(['key' => 'shipping_methods', 'value' => [
            ['code' => 'parcel_locker', 'label' => 'InPost Paczkomat', 'price_gross' => 1600, 'price_eur' => 450],
        ]]);
        Setting::create(['key' => 'blik_phone', 'value' => '600 100 200']);
        Setting::create(['key' => 'company_bank_account', 'value' => '00 0000 0000 0000 0000 0000 0000']);
        Setting::create(['key' => 'contact_email', 'value' => 'kasia@example.com']);
    }

    public function test_the_checkout_offers_blik_to_phone_and_a_transfer_and_promises_no_operator(): void
    {
        $this->cart($this->variant());

        $this->get('/zamowienie')
            ->assertOk()
            ->assertSee('value="blik_phone"', false)
            ->assertSee('value="bank_transfer"', false)
            ->assertDontSee('value="blik"', false)
            ->assertDontSee('value="card"', false)
            ->assertSee('Zamawiam i płacę 255 zł')
            ->assertSee('Na wpłatę czekam 3 dni')
            ->assertDontSee('Przelewy24')
            ->assertDontSee('Apple Pay')
            // The number comes with the order, not before it.
            ->assertDontSee('600 100 200');
    }

    public function test_without_a_phone_number_only_the_transfer_is_offered_and_taken(): void
    {
        Setting::query()->where('key', 'blik_phone')->delete();
        app(Settings::class)->refresh();
        $this->cart($this->variant());

        $this->get('/zamowienie')->assertOk()->assertDontSee('value="blik_phone"', false)->assertSee('value="bank_transfer"', false);
        $this->post('/zamowienie', $this->form(PaymentMethod::PhoneTransfer))->assertSessionHasErrors('payment_method');
        $this->assertSame(0, Order::count());
    }

    public function test_without_an_account_only_blik_is_offered_and_without_both_the_checkout_waits(): void
    {
        $this->cart($this->variant());
        Setting::query()->where('key', 'company_bank_account')->delete();
        app(Settings::class)->refresh();
        $this->get('/zamowienie')->assertOk()->assertSee('value="blik_phone"', false)->assertDontSee('value="bank_transfer"', false);

        Setting::query()->where('key', 'blik_phone')->delete();
        app(Settings::class)->refresh();
        $this->get('/zamowienie')->assertOk()->assertSee('Zamówienia ruszą niedługo')->assertSee('Napisz do mnie')->assertDontSee('Zamawiam i płacę');
        $this->from('/zamowienie')->post('/zamowienie', $this->form(PaymentMethod::BankTransfer))->assertRedirect('/zamowienie');
        $this->assertSame(0, Order::count());
        $this->assertStringContainsString('Czekam', OrderAwaitingPayment::sample('pl')->render());
    }

    public function test_an_order_by_blik_to_phone_puts_the_piece_aside_and_says_how_to_pay(): void
    {
        // Production checks the form's token too; that is not what this test is about.
        $this->app['env'] = 'production';
        $this->withoutMiddleware(PreventRequestForgery::class);
        $this->assertInstanceOf(ManualGateway::class, app(PaymentGateway::class));
        $vase = $this->variant(stock: 3);

        $order = $this->placeOrder($vase, PaymentMethod::PhoneTransfer);

        $this->assertSame([PaymentStatus::Pending, true], [$order->payment_status, $order->stock_reserved]);
        $this->assertSame('2027-01-14 12:00', $order->payment_due_at->format('Y-m-d H:i'));
        // Stock comes off with the payment only; until then the piece is just not for sale.
        $this->assertSame([3, 1, 2], [$vase->fresh()->stock, $vase->fresh()->reserved, $vase->fresh()->available()]);

        $this->get('/zamowienie/potwierdzenie')
            ->assertOk()
            ->assertSee('Dziękuję. Czekam na BLIK-a.')
            ->assertSee('600 100 200')
            ->assertSee('czwartek, 14 stycznia, 12:00');

        Mail::assertQueued(OrderAwaitingPayment::class, function (OrderAwaitingPayment $mail) use ($order) {
            foreach ([$mail->render(), view('checkout::mail.order-awaiting-payment-text', $mail->content()->with + ['order' => $order])->render()] as $body) {
                $this->assertStringContainsString('600 100 200', $body);
                $this->assertStringContainsString('255 zł', $body);
                $this->assertStringContainsString('czwartek, 14 stycznia, 12:00', $body);
                $this->assertStringContainsString('Paczkę wyślę, gdy wpłata dojdzie.', $body);
            }

            return true;
        });
    }

    public function test_an_order_by_transfer_says_it_waits_for_a_transfer(): void
    {
        $order = $this->placeOrder($this->variant(), PaymentMethod::BankTransfer);

        $this->get('/zamowienie/potwierdzenie')->assertOk()->assertSee('Dziękuję. Czekam na przelew.')->assertSee($order->number)->assertDontSee('600 100 200');
    }

    public function test_kasia_confirms_the_blik_in_the_panel_and_the_piece_leaves_the_shelf(): void
    {
        $vase = $this->variant(stock: 3);
        $order = $this->placeOrder($vase, PaymentMethod::PhoneTransfer);

        $this->actingAs(User::factory()->create(['name' => 'Kasia']));
        $this->get('/panel/zamowienia/'.$order->number)
            ->assertOk()
            ->assertSee('Wpłata doszła')
            ->assertSee('255 zł z numerem '.$order->number)
            ->assertSee('Czekam na wpłatę do: czwartek, 14 stycznia, 12:00');
        $this->get('/panel/zamowienia?platnosc=nieoplacone')->assertOk()->assertSee('Czeka na wpłatę do 14.01');

        $this->patch('/panel/zamowienia/'.$order->number.'/wplata')->assertRedirect();
        $this->patch('/panel/zamowienia/'.$order->number.'/wplata');

        $this->assertSame([PaymentStatus::Paid, false], [$order->fresh()->payment_status, $order->fresh()->stock_reserved]);
        $this->assertSame([2, 0], [$vase->fresh()->stock, $vase->fresh()->reserved]);
        Mail::assertQueued(OrderConfirmed::class, 1);
    }

    public function test_the_last_piece_cannot_be_ordered_twice(): void
    {
        $vase = $this->variant(stock: 1);
        // The second customer has it in her cart before the first one orders.
        $this->cart($vase);
        $second = session()->all();
        $this->placeOrder($vase, PaymentMethod::PhoneTransfer);

        $this->flushSession();
        $this->withSession($second)->from('/zamowienie')->post('/zamowienie', $this->form(PaymentMethod::BankTransfer))->assertRedirect();

        $this->assertSame(1, Order::count());
        $this->assertSame([1, 1], [$vase->fresh()->stock, $vase->fresh()->reserved]);
        $this->assertFalse($vase->fresh()->isInStock());
        $this->assertSame(0, ProductVariant::query()->inStock()->count());

        // The race itself, past every check on the page: the lock says no and nothing is written.
        $this->expectException(OutOfStock::class);
        DB::transaction(fn () => app(ReserveStock::class)($vase->id, 1));
    }

    public function test_an_order_refused_at_the_lock_goes_back_with_a_notice_and_saves_nothing(): void
    {
        $vase = $this->variant(stock: 1);
        $this->cart($vase);
        $this->mock(ReserveStock::class)->shouldReceive('__invoke')->andThrow(new OutOfStock($vase->id));

        $this->from('/zamowienie')->post('/zamowienie', $this->form(PaymentMethod::PhoneTransfer))
            ->assertRedirect('/zamowienie')
            ->assertSessionHas('checkout_notice', 'W koszyku coś się zmieniło — sprawdź sumę i zapłać jeszcze raz');

        $this->assertSame(0, Order::count());
        Mail::assertNothingQueued();
    }

    public function test_an_order_past_its_date_closes_once_gives_everything_back_and_tells_the_customer(): void
    {
        $vase = $this->variant(stock: 1);
        $voucher = Voucher::factory()->create(['amount_minor' => 5000, 'balance_minor' => 5000]);
        $this->withSession([VoucherCodes::SESSION_KEY => [$voucher->code]]);
        $order = $this->placeOrder($vase, PaymentMethod::PhoneTransfer, ['expected_vouchers' => 5000]);
        $this->get('/zamowienie/potwierdzenie')->assertOk();
        $this->assertSame([5000, 0], [$order->vouchers_gross, $voucher->fresh()->balance_minor]);

        $this->travel(71)->hours();
        $this->artisan(ExpireUnpaidOrdersCommand::class)->expectsOutput('Zamknięte zamówienia: 0')->assertSuccessful();
        app(ReleaseVoucherHolds::class)();
        $this->assertSame(0, $voucher->fresh()->balance_minor);

        $this->travel(2)->hours();
        $this->artisan(ExpireUnpaidOrdersCommand::class)->expectsOutput('Zamknięte zamówienia: 1')->assertSuccessful();
        $this->artisan(ExpireUnpaidOrdersCommand::class)->expectsOutput('Zamknięte zamówienia: 0')->assertSuccessful();

        $this->assertSame([PaymentStatus::Failed, false], [$order->fresh()->payment_status, $order->fresh()->stock_reserved]);
        $this->assertSame([1, 0, 5000], [$vase->fresh()->stock, $vase->fresh()->reserved, $voucher->fresh()->balance_minor]);
        Mail::assertQueued(OrderExpired::class, 1);
        Mail::assertQueued(OrderExpired::class, function (OrderExpired $mail) use ($order) {
            $html = $mail->render();
            $this->assertStringContainsString('Nic teraz nie płać.', $html);
            $this->assertStringContainsString('zamów je jeszcze raz w sklepie', $html);
            $this->assertStringContainsString('50 zł — wróciła na jego saldo', $html);

            return $mail->hasTo('ania@example.com') && $mail->envelope()->subject === 'Zamówienie '.$order->number.' wygasło';
        });

        // Her page says the same, without sending her to pay or blaming the bank.
        $this->get('/zamowienie/potwierdzenie')->assertOk()->assertSee('To zamówienie wygasło.')->assertDontSee('600 100 200');
    }

    public function test_the_closing_runs_every_hour(): void
    {
        $event = collect(app(Schedule::class)->events())->first(fn ($event) => str_contains((string) $event->command, 'checkout:expire-unpaid-orders'));

        $this->assertSame('0 * * * *', $event?->expression);
    }

    public function test_an_expired_seat_on_a_workshop_hears_nothing_about_the_shop(): void
    {
        $order = $this->placeOrder($this->variant(), PaymentMethod::PhoneTransfer);
        $order->update(['payment_due_at' => now()->subHour()]);
        WorkshopBooking::query()->create(['workshop_date_id' => WorkshopDate::factory()->create()->id, 'order_id' => $order->id, 'seats' => 1, 'status' => BookingStatus::Held, 'expires_at' => now()]);

        foreach ([$waiting = new OrderAwaitingPayment($order->fresh()), new OrderAwaitingPayment(tap($order->fresh(), fn (Order $order) => $order->locale = 'en'))] as $mail) {
            $body = $mail->render();
            $this->assertStringNotContainsString('KRA01M', $body);
            $this->assertDoesNotMatchRegularExpression('/Dostawa|Delivery|PDF|Paczkę/u', $body);
        }
        $this->assertStringContainsString('Zapis potwierdzę mailem', $waiting->render());

        $this->artisan(ExpireUnpaidOrdersCommand::class)->expectsOutput('Zamknięte zamówienia: 1');

        Mail::assertQueued(OrderExpired::class, function (OrderExpired $mail) {
            $html = $mail->render();

            return str_contains($html, 'Miejsce na warsztacie nie jest już dla Ciebie trzymane') && ! str_contains($html, 'w sklepie.');
        });
    }

    public function test_a_late_payment_still_counts_and_takes_only_pieces_nobody_else_waits_for(): void
    {
        $vase = $this->variant(stock: 1);
        $late = $this->placeOrder($vase, PaymentMethod::BankTransfer);
        $this->travel(4)->days();
        $this->artisan(ExpireUnpaidOrdersCommand::class);
        $this->flushSession();
        $other = $this->placeOrder($vase, PaymentMethod::PhoneTransfer);

        $this->actingAs(User::factory()->create());
        $this->get('/panel/zamowienia/'.$late->number)->assertOk()->assertSee('Zamknięte bez wpłaty')->assertSee('Wpłata doszła');
        $this->patch('/panel/zamowienia/'.$late->number.'/wplata')->assertRedirect();

        $this->assertSame(PaymentStatus::Paid, $late->fresh()->payment_status);
        $this->assertSame(1, $late->items()->sole()->missing_quantity);
        // The piece still waits for the customer who ordered it second.
        $this->assertSame([1, 1], [$vase->fresh()->stock, $vase->fresh()->reserved]);

        $this->patch('/panel/zamowienia/'.$other->number.'/wplata');
        $this->assertSame([0, 0], [$vase->fresh()->stock, $vase->fresh()->reserved]);
        $this->assertSame(0, (int) $other->items()->sole()->missing_quantity);
    }

    public function test_ordering_the_same_again_gives_back_the_pieces_of_the_first_order(): void
    {
        $vase = $this->variant(stock: 2);
        $first = $this->placeOrder($vase, PaymentMethod::PhoneTransfer);
        $this->get('/zamowienie/potwierdzenie')->assertOk();

        $second = $this->placeOrder($vase, PaymentMethod::BankTransfer);

        $this->assertSame([PaymentStatus::Failed, PaymentStatus::Pending], [$first->fresh()->payment_status, $second->payment_status]);
        $this->assertSame([2, 1], [$vase->fresh()->stock, $vase->fresh()->reserved]);
        Mail::assertNotQueued(OrderExpired::class);
    }

    public function test_a_second_purchase_leaves_the_first_order_waiting(): void
    {
        $vase = $this->variant(stock: 2);
        $first = $this->placeOrder($vase, PaymentMethod::PhoneTransfer);
        $this->get('/zamowienie/potwierdzenie')->assertOk();

        $this->placeOrder($bowl = $this->variant(stock: 2), PaymentMethod::PhoneTransfer);

        $this->assertSame(PaymentStatus::Pending, $first->fresh()->payment_status);
        $this->assertSame([1, 1], [$vase->fresh()->reserved, $bowl->fresh()->reserved]);
    }

    public function test_a_placed_order_with_its_cart_still_full_leads_to_its_confirmation(): void
    {
        $order = $this->placeOrder($this->variant(stock: 1), PaymentMethod::PhoneTransfer);

        // The confirmation never loaded, so the cart is still there: no second order, no „sold out” for her own piece.
        $this->get('/zamowienie')->assertRedirect('/zamowienie/potwierdzenie');
        $this->assertTrue(Order::sole()->is($order));
    }

    public function test_the_form_sent_twice_makes_one_order(): void
    {
        $order = $this->placeOrder($this->variant(stock: 1), PaymentMethod::PhoneTransfer);

        $this->post('/zamowienie', $this->form(PaymentMethod::PhoneTransfer))->assertRedirect('/zamowienie/potwierdzenie');
        $this->assertTrue(Order::sole()->is($order));
    }

    public function test_vouchers_that_cover_everything_reserve_nothing_and_leave_no_deadline(): void
    {
        $vase = $this->variant(stock: 2);
        $voucher = Voucher::factory()->create(['amount_minor' => 30000, 'balance_minor' => 30000]);
        $this->withSession([VoucherCodes::SESSION_KEY => [$voucher->code]]);

        $order = $this->placeOrder($vase, PaymentMethod::PhoneTransfer, ['expected_vouchers' => 25500]);

        $this->assertSame([PaymentMethod::Voucher, PaymentStatus::Paid, null], [$order->payment_method, $order->payment_status, $order->payment_due_at]);
        $this->assertSame([1, 0], [$vase->fresh()->stock, $vase->fresh()->reserved]);
    }

    public function test_the_english_checkout_says_euro_is_not_open_yet_and_takes_no_order(): void
    {
        $vase = $this->variant(stock: 3);
        $vase->prices()->create(['currency' => 'EUR', 'amount_minor' => 3900]);
        $vase->product->translations()->create(['locale' => 'en', 'name' => 'Vase', 'slug' => 'vase', 'description' => 'A vase.']);
        $this->postJson('/en/basket', ['variant_id' => $vase->id])->assertOk();

        $this->get('/en/checkout')
            ->assertOk()
            ->assertSee('Ordering in euro isn’t open yet')
            ->assertSee('href="mailto:kasia@example.com"', false)
            ->assertDontSee('name="payment_method"', false)
            ->assertDontSee('Order and pay');

        $this->from('/en/checkout')->post('/en/checkout', [...$this->form(PaymentMethod::BankTransfer), 'expected_total' => 4350])->assertRedirect('/en/checkout');
        $this->assertSame(0, Order::count());
    }

    public function test_the_mails_are_previewed_with_a_way_to_pay_the_shop_has(): void
    {
        $order = SampleOrder::make('pl');

        $this->assertTrue($order->payment_method->isManual());
        $this->assertStringContainsString('600 100 200', (new OrderAwaitingPayment($order))->render());
        $this->assertStringContainsString('Please don’t pay now', OrderExpired::sample('en')->locale('en')->render());
    }

    private function variant(int $stock = 3): ProductVariant
    {
        return ProductVariant::factory()
            ->for(Product::factory()->create(['category_id' => Category::factory(), 'is_published' => true, 'stamp_enabled' => false]))
            ->create(['price_gross' => 23900, 'stock' => $stock]);
    }

    private function cart(ProductVariant $variant): void
    {
        $this->postJson('/koszyk', ['variant_id' => $variant->id])->assertOk();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function placeOrder(ProductVariant $variant, PaymentMethod $method, array $overrides = []): Order
    {
        $this->cart($variant);
        $this->post('/zamowienie', $this->form($method, $overrides))->assertSessionHasNoErrors()->assertRedirect('/zamowienie/potwierdzenie');

        return Order::query()->latest('id')->firstOrFail();
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(PaymentMethod $method, array $overrides = []): array
    {
        return [
            'name' => 'Ania Kowalska',
            'email' => 'ania@example.com',
            'phone' => '600 100 200',
            'shipping_method' => 'parcel_locker',
            'locker_code' => 'KRA01M',
            'payment_method' => $method->value,
            'accept_terms' => '1',
            'expected_total' => 25500,
            ...$overrides,
        ];
    }
}
