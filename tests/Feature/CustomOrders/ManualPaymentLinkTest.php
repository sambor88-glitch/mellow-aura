<?php

namespace Tests\Feature\CustomOrders;

use App\Models\User;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Mail\OrderAwaitingPayment;
use App\Modules\Checkout\Models\Order;
use App\Modules\CustomOrders\Actions\SendPaymentLink;
use App\Modules\CustomOrders\Enums\BriefKind;
use App\Modules\CustomOrders\Enums\CustomOrderStatus;
use App\Modules\CustomOrders\Enums\PaymentLinkStatus;
use App\Modules\CustomOrders\Mail\PaymentLinkSent;
use App\Modules\CustomOrders\Models\CustomOrderRequest;
use App\Modules\CustomOrders\Models\PaymentLink;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Models\Setting;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Paying a link without an operator (MA-359): BLIK to Kasia's phone or a bank transfer, one order waiting per link, and
 * Kasia's confirmation in the panel starts the work.
 */
class ManualPaymentLinkTest extends TestCase
{
    use RefreshDatabase;

    private PaymentLink $link;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
        config(['services.przelewy24.enabled' => false]);
        Setting::query()->updateOrCreate(['key' => 'blik_phone'], ['value' => '600 100 200']);
        Setting::query()->updateOrCreate(['key' => 'company_bank_account'], ['value' => '61 1090 1014 0000 0712 1981 2874']);
        $this->travelTo(CarbonImmutable::parse('2026-10-26 12:00', 'Europe/Warsaw'));

        $this->link = app(SendPaymentLink::class)(CustomOrderRequest::query()->create([
            'name' => 'Ola',
            'email' => 'ola@example.com',
            'phone' => '600 100 200',
            'kind' => BriefKind::Mugs,
            'description' => 'Kubki dla świadków',
            'quote' => 90000,
            'status' => CustomOrderStatus::Quoting,
        ]), 90000);
    }

    public function test_the_link_and_its_mail_promise_only_what_the_shop_has(): void
    {
        Mail::assertQueued(PaymentLinkSent::class, function (PaymentLinkSent $mail) {
            $mail->assertDontSeeInHtml('Przelewy24')->assertDontSeeInText('kartą');

            return true;
        });

        $this->get($this->link->url())
            ->assertOk()
            ->assertSee('value="blik_phone"', false)
            ->assertSee('value="bank_transfer"', false)
            ->assertDontSee('value="card"', false)
            ->assertDontSee('blik_code', false)
            ->assertSee('Zamawiam i płacę 900 zł')
            ->assertSee('Zacznę, gdy przelew dojdzie')
            ->assertDontSee('bank potwierdzi')
            ->assertDontSee('Przelewy24');
    }

    public function test_the_money_kasia_confirms_starts_the_work(): void
    {
        $this->pay('blik_phone');
        $order = Order::sole();

        $this->get(route('custom-orders.payment.confirmation'))
            ->assertSee('Czekam na Twoją wpłatę')
            ->assertSee('czekam do czw. 29 października, 12:00')
            ->assertSee('600 100 200')
            ->assertDontSee('kilka sekund');

        $this->actingAs(User::factory()->create())->get(route('admin.custom-orders.index'))
            ->assertSee('Czeka na wpłatę do 29.10, 12:00')
            ->assertSee('potwierdź w zamówieniu '.$order->number)
            ->assertSee(route('admin.orders.show', $order));
        $this->patch(route('admin.orders.paid', $order));

        $this->assertSame([PaymentLinkStatus::Paid, CustomOrderStatus::InProgress], [$this->link->fresh()->status, $this->link->customOrderRequest->fresh()->status]);
        $this->get(route('custom-orders.payment.confirmation'))->assertSee('Dziękuję, zaczynam')->assertDontSee('600 100 200');
        $this->get($this->link->url())->assertSee('Ta wpłata już jest');
    }

    public function test_a_second_try_keeps_one_order_and_only_changes_the_way_to_pay(): void
    {
        $this->pay('blik_phone');
        $order = Order::sole();

        $this->get($this->link->url())
            ->assertSee('zamówienie '.$order->number.' czeka już na Twoją wpłatę')
            ->assertSee('600 100 200')
            ->assertSee('Zmieniam sposób płatności')
            ->assertDontSee('Zamawiam i płacę');

        $this->pay('blik_phone', terms: false);
        Mail::assertQueued(OrderAwaitingPayment::class, 1);

        $this->pay('bank_transfer', terms: false);
        $this->assertSame(1, Order::count());
        $this->assertSame(PaymentMethod::BankTransfer, $order->fresh()->payment_method);
        $this->assertTrue($order->payment_due_at->equalTo($order->fresh()->payment_due_at));
        // The details for the new way go out again.
        Mail::assertQueued(OrderAwaitingPayment::class, 2);
        $this->get(route('custom-orders.payment.confirmation'))->assertSee('Dane do przelewu');
    }

    public function test_with_one_way_to_pay_a_waiting_link_shows_only_the_details(): void
    {
        Setting::query()->where('key', 'blik_phone')->update(['value' => null]);
        $this->pay('bank_transfer');

        $this->get($this->link->url())->assertSee('Dane do przelewu')->assertDontSee('<input type="radio"', false);
    }

    public function test_a_link_that_ran_out_still_shows_the_money_it_waits_for(): void
    {
        $this->travelTo($this->link->expires_at->subHour());
        $this->pay('blik_phone');
        $this->travel(2)->hours();

        $this->get($this->link->url())->assertSee('czeka już na Twoją wpłatę')->assertDontSee('nieaktualny')->assertDontSee('<input type="radio"', false);
    }

    public function test_money_that_never_came_opens_the_link_again(): void
    {
        // Before the hourly command closed the order, and after it did.
        foreach ([PaymentStatus::Pending, PaymentStatus::Failed] as $status) {
            $this->pay('blik_phone');
            $this->travel(73)->hours();
            Order::query()->latest('id')->first()->update(['payment_status' => $status]);

            $this->get(route('custom-orders.payment.confirmation'))
                ->assertRedirect($this->link->url())
                ->assertSessionHas('payment_notice', fn (string $notice) => str_starts_with($notice, 'Czas na wpłatę minął'));
            $this->get($this->link->url())->assertSee('Czas na wpłatę minął')->assertSee('Zamawiam i płacę');
        }

        $this->pay('blik_phone');
        $this->assertSame(3, Order::count());
    }

    public function test_without_a_number_or_an_account_the_link_asks_to_write(): void
    {
        Setting::query()->whereIn('key', ['blik_phone', 'company_bank_account'])->update(['value' => null]);

        $this->get(route('custom-orders.payment.show', $this->link->token))
            ->assertOk()
            ->assertSee('Napisz do mnie w sprawie wpłaty')
            ->assertDontSee('name="payment_method"', false);
    }

    private function pay(string $method, bool $terms = true): void
    {
        $this->post(route('custom-orders.payment.store', $this->link->token), ['payment_method' => $method, ...($terms ? ['accept_terms' => '1'] : [])])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('custom-orders.payment.confirmation'));
    }
}
