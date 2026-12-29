<?php

namespace Tests\Feature\SalesLimit;

use App\Models\User;
use App\Modules\Checkout\Enums\OrderStatus;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Events\OrderPaid;
use App\Modules\Checkout\Models\Order;
use App\Modules\SalesLimit\Actions\WarnAboutLimit;
use App\Modules\SalesLimit\Enums\LimitLevel;
use App\Modules\SalesLimit\Mail\SalesLimitWarning;
use App\Modules\SalesLimit\Models\OutsideSale;
use App\Modules\SalesLimit\Models\SalesLimit;
use App\Modules\SalesLimit\Support\Quarter;
use App\Modules\SalesLimit\Support\QuarterSummary;
use App\Modules\SalesLimit\Support\SalesCounter;
use App\Modules\Settings\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;
use Tests\TestCase;

/**
 * The counter of the quarterly limit for sales without a registered business (MA-360).
 */
class SalesLimitTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $this->travelTo('2026-11-15 10:00');
        Setting::query()->updateOrCreate(['key' => 'contact_email'], ['value' => 'kasia@example.com']);
    }

    public function test_a_quarter_starts_and_ends_at_midnight_in_warsaw(): void
    {
        $this->order(100_00, ['paid_at' => Carbon::parse('2026-09-30 21:59:59', 'UTC')->setTimezone(config('app.timezone'))]);
        $this->order(20_00, ['paid_at' => Carbon::parse('2026-09-30 22:00:00', 'UTC')->setTimezone(config('app.timezone'))]);
        $this->order(3_00, ['paid_at' => Carbon::parse('2026-12-31 22:59:59', 'UTC')->setTimezone(config('app.timezone'))]);
        $this->order(4000_00, ['paid_at' => Carbon::parse('2026-12-31 23:00:00', 'UTC')->setTimezone(config('app.timezone'))]);

        $this->assertSame(23_00, $this->summary()->total());
        $this->assertSame(100_00, $this->summary('2026-3')->total());
        // 0:30 on New Year's Day in Kraków is still the old year in UTC.
        $this->assertSame('2027-1', Quarter::of(Carbon::parse('2026-12-31 23:30', 'UTC'))->key());
    }

    public function test_paid_orders_count_with_delivery_and_what_a_voucher_paid_is_not_counted_again(): void
    {
        // The voucher is bought, then pays for part of one order and for the whole of another.
        $this->order(200_00, ['shipping_gross' => 0]);
        $this->order(255_00, ['shipping_gross' => 16_00, 'vouchers_gross' => 50_00]);
        $this->order(150_00, ['vouchers_gross' => 150_00, 'payment_method' => PaymentMethod::Voucher]);

        $summary = $this->summary();
        $this->assertSame(405_00, $summary->shop);
        $this->assertSame(2, $summary->shopOrders);
    }

    public function test_test_refused_and_unpaid_orders_do_not_count_but_the_awaited_money_shows(): void
    {
        $this->order(10_00, ['payment_provider_id' => 'transfer-2026-11-15']);
        $this->order(500_00, ['payment_provider_id' => 'test-abc']);
        $this->order(500_00, ['payment_status' => PaymentStatus::Failed, 'paid_at' => null]);
        $waiting = ['payment_status' => PaymentStatus::Pending, 'paid_at' => null, 'payment_method' => PaymentMethod::BankTransfer];
        $this->order(10_800_00, [...$waiting, 'payment_due_at' => now()->addDay()]);
        $this->order(20_00, [...$waiting, 'payment_method' => PaymentMethod::PhoneTransfer, 'payment_due_at' => now()->addDay()]);
        $this->order(300_00, [...$waiting, 'payment_due_at' => now()->subMinute()]);
        $this->order(300_00, [...$waiting, 'payment_method' => PaymentMethod::Blik]);

        $summary = $this->summary();
        $this->assertSame(10_00, $summary->total());
        $this->assertSame([10_820_00, 2], [$summary->pending, $summary->pendingOrders]);

        $this->actingAs(User::factory()->create())
            ->get('/panel/limit-sprzedazy')
            ->assertOk()
            ->assertSeeInOrder(['Czeka na wpłatę', '10820 zł', 'przekroczysz limit o 16,50 zł'])
            ->assertSee('Zwrotów nie odejmuję');
    }

    public function test_euro_is_turned_into_grosze_at_the_orders_rate_and_listed_when_there_is_none(): void
    {
        $this->order(39_99, ['currency' => 'EUR', 'eur_rate' => '4.2537']);
        $missing = $this->order(50_00, ['currency' => 'EUR', 'eur_rate' => null]);

        $summary = $this->summary();
        // 39.99 × 4.2537 = 170.105…
        $this->assertSame(170_11, $summary->shop);
        $this->assertSame([$missing->id], $summary->uncounted->pluck('id')->all());

        $this->actingAs(User::factory()->create())
            ->get('/panel/limit-sprzedazy')
            ->assertSeeInOrder(['nie mają zapisanego kursu euro', $missing->number.' — 50 €']);
    }

    public function test_kasia_adds_corrects_and_removes_a_sale_outside_the_shop(): void
    {
        $this->order(100_00);
        $this->actingAs(User::factory()->create());

        $this->post('/panel/limit-sprzedazy/sprzedaz', ['sold_on' => '2026-10-01', 'amount' => '1 250,50 zł', 'description' => 'Warsztat, gotówka'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/panel/limit-sprzedazy#poza-sklepem');
        $sale = OutsideSale::query()->sole();
        $this->assertSame(1250_50, $sale->amount);
        $this->assertSame([100_00, 1250_50, 1350_50], [$this->summary()->shop, $this->summary()->outside, $this->summary()->total()]);
        $this->get('/panel/limit-sprzedazy')->assertSeeInOrder(['1350,50 zł', 'Zamówienia ze sklepu', '100 zł', 'Sprzedaż poza sklepem', '1250,50 zł', 'Warsztat, gotówka']);

        // Moved to the last day of the quarter before, it leaves the current one.
        $this->put('/panel/limit-sprzedazy/sprzedaz/'.$sale->id, ['sold_on' => '2026-09-30', 'amount' => '80', 'description' => 'Wypał'])
            ->assertRedirect('/panel/limit-sprzedazy?kwartal=2026-3#poza-sklepem');
        $this->assertSame(0, $this->summary()->outside);
        $this->assertSame(80_00, $this->summary('2026-3')->outside);
        $this->get('/panel/limit-sprzedazy?kwartal=2026-3')->assertSeeInOrder(['3. kwartał 2026', 'Wypał'])->assertDontSee('Czeka na wpłatę');

        $this->delete('/panel/limit-sprzedazy/sprzedaz/'.$sale->id)->assertRedirect();
        $this->assertSame(0, OutsideSale::query()->count());
    }

    public function test_a_mistake_in_a_sale_is_explained_in_its_own_form(): void
    {
        $this->actingAs(User::factory()->create());

        $this->post('/panel/limit-sprzedazy/sprzedaz', ['sold_on' => '2026-11-16', 'amount' => 'sto', 'description' => ''])
            ->assertRedirect('/panel/limit-sprzedazy#nowa-sprzedaz')
            ->assertSessionHasErrorsIn('sale', [
                'sold_on' => 'Ta data jest w przyszłości — dopisz sprzedaż, gdy już będzie',
                'amount' => 'Wpisz kwotę cyframi, np. 350 albo 79,90',
                'description' => 'Napisz krótko, co to było — np. „warsztat, gotówka”',
            ]);
        $this->post('/panel/limit-sprzedazy/sprzedaz', ['sold_on' => '2025-12-31', 'amount' => '0,00', 'description' => 'x'])
            ->assertSessionHasErrorsIn('sale', ['sold_on' => 'Limit liczy się od 1 stycznia 2026 — wcześniejszej sprzedaży nie dopisuj', 'amount' => 'Wpisz kwotę większą od zera']);
        $this->assertSame(0, OutsideSale::query()->count());

        $sale = $this->outside(50_00);
        $this->followingRedirects()->put('/panel/limit-sprzedazy/sprzedaz/'.$sale->id, ['sold_on' => '2026-11-10', 'amount' => '-5', 'description' => 'Wypał'])
            ->assertSee('Wpisz kwotę cyframi, np. 350 albo 79,90')
            ->assertSee('id="amount-'.$sale->id.'" name="amount" type="text" value="-5"', false);
        $this->assertSame(50_00, $sale->fresh()->amount);
    }

    public function test_every_quarter_keeps_the_limit_from_its_time(): void
    {
        $this->assertSame(10_813_50, $this->summary('2026-1')->limit);
        $this->travelTo('2027-07-01 00:00');
        $this->actingAs(User::factory()->create());
        $this->post('/panel/limit-sprzedazy/limity', ['valid_from' => '2027-07-01', 'amount' => '12000'])
            ->assertSessionHasNoErrors()
            ->assertRedirect('/panel/limit-sprzedazy#limity');

        $this->assertSame([10_813_50, 11_137_50, 12_000_00], [$this->summary('2026-4')->limit, $this->summary('2027-2')->limit, $this->summary()->limit]);

        $this->post('/panel/limit-sprzedazy/limity', ['valid_from' => '2027-07-01', 'amount' => '13000'])
            ->assertSessionHasErrorsIn('limit', ['valid_from' => 'Limit od tego dnia już jest na liście — popraw jego kwotę']);
        $this->post('/panel/limit-sprzedazy/limity', ['valid_from' => '2027-08-01', 'amount' => '13000'])
            ->assertSessionHasErrorsIn('limit', ['valid_from' => 'Limit zmienia się z początkiem kwartału — wybierz 1 stycznia, 1 kwietnia, 1 lipca albo 1 października']);

        [$first, , $last] = SalesLimit::query()->orderBy('valid_from')->get()->all();
        $this->put('/panel/limit-sprzedazy/limity/'.$last->id, ['amount' => '12500,50'])->assertSessionHasNoErrors();
        $this->assertSame(12_500_50, $this->summary()->limit);
        $this->delete('/panel/limit-sprzedazy/limity/'.$last->id);
        $this->delete('/panel/limit-sprzedazy/limity/'.$first->id);
        $this->assertSame(['2026-01-01', '2027-01-01'], SalesLimit::query()->orderBy('valid_from')->get()->map(fn (SalesLimit $limit) => $limit->valid_from->toDateString())->all());
    }

    public function test_a_year_without_its_own_limit_brings_a_reminder(): void
    {
        $this->actingAs(User::factory()->create());
        $this->travelTo('2027-12-31 23:59');
        $this->get('/panel/limit-sprzedazy')->assertDontSee('Sprawdź limit sprzedaży');

        $this->travelTo('2028-01-01 00:00');
        $this->get('/panel/limit-sprzedazy')->assertSee('Sprawdź limit sprzedaży na 2028 rok');
        $this->get('/panel')->assertSee('Sprawdź limit sprzedaży na 2028 rok');
        $this->get('/panel/limit-sprzedazy?kwartal=2027-4')->assertDontSee('Sprawdź limit sprzedaży');
    }

    public function test_the_screen_and_the_dashboard_warn_from_80_and_from_100_percent(): void
    {
        $this->actingAs(User::factory()->create());
        // 80% of 10 813,50 zł is 8650,80 zł.
        $sale = $this->outside(8650_79);
        foreach (['/panel', '/panel/limit-sprzedazy'] as $page) {
            $this->get($page)->assertOk()->assertDontSee('Zbliżasz się do limitu');
        }

        $sale->update(['amount' => 8650_80]);
        foreach (['/panel', '/panel/limit-sprzedazy'] as $page) {
            $this->get($page)->assertSeeInOrder(['Zbliżasz się do limitu sprzedaży: 80%', '2162,70 zł', '7 dni', 'CEIDG', 'Potwierdź z księgową']);
        }

        $sale->update(['amount' => 10_813_50]);
        $this->get('/panel')->assertSee('Limit sprzedaży wykorzystany co do grosza')->assertDontSee('Zbliżasz się');

        $sale->update(['amount' => 10_813_51]);
        foreach (['/panel', '/panel/limit-sprzedazy'] as $page) {
            $this->get($page)->assertSeeInOrder(['Limit sprzedaży przekroczony o 0,01 zł', 'trzeba zarejestrować firmę', '7 dni', 'CEIDG', 'Potwierdź z księgową']);
        }
    }

    public function test_kasia_gets_one_mail_at_80_and_one_at_100_percent(): void
    {
        Mail::fake();
        $this->actingAs(User::factory()->create());

        OrderPaid::dispatch($this->order(8000_00));
        Mail::assertNotQueued(SalesLimitWarning::class);

        OrderPaid::dispatch($this->order(700_00));
        OrderPaid::dispatch($this->order(10_00));
        Mail::assertQueued(SalesLimitWarning::class, 1);
        Mail::assertQueued(SalesLimitWarning::class, function (SalesLimitWarning $mail) {
            $mail->assertHasSubject('Zbliżasz się do limitu sprzedaży — 4. kwartał 2026');
            $mail->assertSeeInHtml('Od początku kwartału sprzedałaś za 8700 zł.');
            $mail->assertSeeInText('zostało 2113,50 zł');

            return $mail->hasTo('kasia@example.com') && $mail->level === LimitLevel::Near;
        });

        $this->post('/panel/limit-sprzedazy/sprzedaz', ['sold_on' => '2026-11-15', 'amount' => '3000', 'description' => 'SumUp'])->assertSessionHasNoErrors();
        OrderPaid::dispatch($this->order(10_00));
        Mail::assertQueued(SalesLimitWarning::class, 2);
        Mail::assertQueued(SalesLimitWarning::class, function (SalesLimitWarning $mail) {
            if ($mail->level !== LimitLevel::Reached) {
                return false;
            }
            $mail->assertHasSubject('Limit sprzedaży przekroczony — 4. kwartał 2026');
            $mail->assertSeeInText('jesteś 896,50 zł ponad nim');
            $mail->assertSeeInText('7 dni od dnia przekroczenia na wniosek w CEIDG');

            return true;
        });

        // A new quarter starts from zero and warns on its own.
        $this->travelTo('2027-01-02 10:00');
        OrderPaid::dispatch($this->order(9000_00));
        Mail::assertQueued(SalesLimitWarning::class, 3);
    }

    public function test_a_sale_that_jumps_over_both_thresholds_sends_only_the_stronger_mail(): void
    {
        Mail::fake();
        $sale = $this->outside(11_000_00);
        $warn = app(WarnAboutLimit::class);

        $warn(Quarter::current());
        $sale->update(['amount' => 9000_00]);
        $warn(Quarter::current());

        Mail::assertQueued(SalesLimitWarning::class, 1);
        Mail::assertQueued(SalesLimitWarning::class, fn (SalesLimitWarning $mail) => $mail->level === LimitLevel::Reached);
    }

    public function test_without_an_address_the_mail_waits_and_a_broken_counter_never_stops_a_payment(): void
    {
        Mail::fake();
        Setting::query()->where('key', 'contact_email')->delete();
        $this->outside(9000_00);
        app(WarnAboutLimit::class)(Quarter::current());
        $this->assertSame(0, DB::table('sales_limit_notices')->count());

        Setting::query()->updateOrCreate(['key' => 'contact_email'], ['value' => 'kasia@example.com']);
        $this->mock(SalesCounter::class)->shouldReceive('summary')->once()->andThrow(new RuntimeException('Baza nie odpowiada'));
        OrderPaid::dispatch($this->order(10_00));
        Mail::assertNotQueued(SalesLimitWarning::class);
    }

    public function test_only_the_owner_opens_it_and_sees_the_warning(): void
    {
        $sale = $this->outside(12_000_00);
        $this->get('/panel/limit-sprzedazy')->assertRedirect('/panel/logowanie');

        $this->actingAs(User::factory()->helper()->create());
        $this->get('/panel/limit-sprzedazy')->assertForbidden();
        $this->post('/panel/limit-sprzedazy/sprzedaz', ['sold_on' => '2026-11-15', 'amount' => '1', 'description' => 'x'])->assertForbidden();
        $this->delete('/panel/limit-sprzedazy/sprzedaz/'.$sale->id)->assertForbidden();
        $this->post('/panel/limit-sprzedazy/limity', ['valid_from' => '2028-01-01', 'amount' => '1'])->assertForbidden();
        $this->get('/panel')->assertOk()->assertDontSee('Limit sprzedaży');
        $this->assertSame([], $this->getJson('/panel/szukaj?q=limit')->json('groups'));
    }

    public function test_an_address_with_a_wrong_or_future_quarter_opens_the_current_one(): void
    {
        $this->actingAs(User::factory()->create());

        foreach (['', '?kwartal=2027-1', '?kwartal=2025-4', '?kwartal=2026-9', '?kwartal[]=1'] as $query) {
            $this->get('/panel/limit-sprzedazy'.$query)->assertOk()->assertSee('4. kwartał 2026')->assertSee('trwa');
        }
        $this->get('/panel/limit-sprzedazy?kwartal=2026-1')->assertOk()->assertSee('2. kwartał 2026 →')->assertDontSee('4. kwartał 2025');
    }

    private function summary(?string $quarter = null): QuarterSummary
    {
        return app(SalesCounter::class)->summary(Quarter::fromKey($quarter));
    }

    private function outside(int $amount): OutsideSale
    {
        return OutsideSale::query()->create(['sold_on' => '2026-11-10', 'amount' => $amount, 'description' => 'Warsztat']);
    }

    /** @param  array<string, mixed>  $attributes */
    private function order(int $total, array $attributes = []): Order
    {
        $order = Order::create([
            'status' => OrderStatus::InProgress, 'name' => 'Anna Nowak', 'email' => 'ania@example.com', 'phone' => '600100200',
            'shipping_method' => 'parcel_locker', 'locker_code' => 'KRA01M', 'shipping_gross' => 0, 'total_gross' => $total, 'vouchers_gross' => 0,
            'currency' => 'PLN', 'payment_method' => PaymentMethod::BankTransfer, 'payment_status' => PaymentStatus::Paid, 'paid_at' => now(),
            ...$attributes,
        ]);
        $order->update(['number' => 'MA-2026-'.(1000 + $order->id)]);

        return $order;
    }
}
