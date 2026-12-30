<?php

namespace Tests\Feature\Workshops;

use App\Models\User;
use App\Modules\Checkout\Enums\OrderStatus;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Mail\OrderAwaitingPayment;
use App\Modules\Checkout\Models\Order;
use App\Modules\Gifts\Models\Voucher;
use App\Modules\Settings\Database\Seeders\SettingsSeeder;
use App\Modules\Settings\Models\Setting;
use App\Modules\Workshops\Enums\BookingStatus;
use App\Modules\Workshops\Mail\BookingConfirmed;
use App\Modules\Workshops\Models\WorkshopBooking;
use App\Modules\Workshops\Models\WorkshopDate;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * Booking a workshop without a payment operator (MA-359): BLIK to Kasia's phone or a bank transfer, the seats held until
 * the money comes in and Kasia confirms it in the panel.
 */
class WorkshopManualPaymentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Mail::fake();
        $this->withoutVite();
        $this->seed(SettingsSeeder::class);
        config(['services.przelewy24.enabled' => false]);
        $this->setting('blik_phone', '600 100 200');
        $this->setting('company_bank_account', '61 1090 1014 0000 0712 1981 2874');
        $this->travelTo(CarbonImmutable::parse('2026-10-26 12:00', 'Europe/Warsaw'));
    }

    public function test_a_far_date_takes_both_ways_and_promises_nothing_an_operator_does(): void
    {
        $this->get(route('workshops.booking.create', $this->date()))
            ->assertOk()
            ->assertSee('value="blik_phone"', false)
            ->assertSee('value="bank_transfer"', false)
            ->assertDontSee('value="card"', false)
            ->assertDontSee('blik_code', false)
            ->assertSee('Trzymam miejsce do wt. 27 października, 12:00')
            ->assertSee('Trzymam miejsce do czw. 29 października, 12:00')
            ->assertSee('Potwierdzę zapis, gdy przelew dojdzie')
            ->assertDontSee('Wysyłka po')
            ->assertDontSee('bank potwierdzi')
            ->assertDontSee('15 minut')
            ->assertDontSee('Przelewy24');

        $this->get(route('workshops.index'))
            ->assertSee('zapłać BLIK-iem na telefon albo przelewem — trzymam miejsce od zapisu')
            ->assertSee('Przelew przyjmuję najpóźniej 4 dni przed warsztatem.')
            ->assertDontSee('miejsce jest Twoje od razu')
            ->assertDontSee('Przelewy24');
    }

    public function test_a_transfer_needs_four_days_before_the_start(): void
    {
        $this->get(route('workshops.booking.create', $this->date('2026-10-30 12:00')))->assertSee('value="bank_transfer"', false);

        $near = $this->date('2026-10-30 11:59');
        $this->get(route('workshops.booking.create', $near))->assertSee('value="blik_phone"', false)->assertDontSee('value="bank_transfer"', false);
        $this->post(route('workshops.booking.store', $near), $this->form(['payment_method' => 'bank_transfer']))
            ->assertSessionHasErrors(['payment_method' => 'Tak już nie zapłacisz za ten termin — wybierz inny sposób']);
        $this->assertSame(0, Order::count());
    }

    public function test_the_seats_and_the_order_wait_until_the_same_moment_never_past_the_start(): void
    {
        foreach ([
            ['2026-10-31 11:00', 'blik_phone', '2026-10-27 12:00'],
            ['2026-10-31 11:00', 'bank_transfer', '2026-10-29 12:00'],
            ['2026-10-26 18:00', 'blik_phone', '2026-10-26 18:00'],
        ] as [$startsAt, $method, $until]) {
            $this->flushSession();
            $this->book($this->date($startsAt), ['payment_method' => $method]);

            $booking = WorkshopBooking::query()->latest('id')->first();
            $this->assertSame($until, $booking->expires_at->format('Y-m-d H:i'));
            $this->assertTrue($booking->expires_at->equalTo($booking->order->payment_due_at));
            $this->assertSame([BookingStatus::Held, PaymentStatus::Pending], [$booking->status, $booking->order->payment_status]);
        }
    }

    public function test_a_longer_time_to_pay_from_the_panel_still_ends_at_the_start(): void
    {
        $this->setting('payment_due_days', '14');
        $this->book($this->date(), ['payment_method' => 'bank_transfer']);
        $this->assertSame('2026-10-31 11:00', WorkshopBooking::query()->latest('id')->first()->expires_at->format('Y-m-d H:i'));
    }

    public function test_without_a_number_a_near_date_asks_to_write_instead(): void
    {
        $this->setting('blik_phone', null);
        $near = $this->date('2026-10-27 11:00');

        $this->get(route('workshops.booking.create', $near))
            ->assertOk()
            ->assertSee('Na ten termin napisz do mnie')
            ->assertDontSee('name="payment_method"', false);
        $this->get(route('workshops.index'))->assertSee('Wybierz termin i napisz do mnie');

        $this->post(route('workshops.booking.store', $near), $this->form(['payment_method' => null]))
            ->assertSessionHasErrors(['payment_method' => 'Na ten termin wpłata już nie zdąży dojść — napisz do mnie, a zapiszę Cię sama']);
    }

    public function test_a_voucher_for_the_whole_sum_books_a_near_date_with_no_other_way_to_pay(): void
    {
        $this->setting('blik_phone', null);
        $near = $this->date('2026-10-27 11:00');
        $voucher = $this->voucher(30000);

        $this->get(route('workshops.booking.create', $near))->assertOk()->assertSee('Zapiszesz się tu voucherem');

        $this->post(route('workshops.booking.store', $near), $this->form(['payment_method' => null, 'vouchers' => [$voucher->code], 'expected_vouchers' => 22000]))
            ->assertRedirect(route('workshops.booking.confirmation'));

        $this->assertSame([PaymentStatus::Paid, PaymentMethod::Voucher], [Order::sole()->payment_status, Order::sole()->payment_method]);
        $this->assertSame(BookingStatus::Confirmed, WorkshopBooking::sole()->status);
    }

    public function test_the_confirmation_says_how_to_pay_and_kasia_makes_the_seat_hers(): void
    {
        $date = $this->date(seats: 2);
        $this->book($date);
        $order = Order::sole();

        $this->get(route('workshops.booking.confirmation'))
            ->assertOk()
            ->assertSee('Trzymam dla Ciebie miejsce')
            ->assertSee('do wt. 27 października, 12:00')
            ->assertSee('600 100 200')
            ->assertSee('220 zł')
            ->assertDontSee('kilka sekund')
            ->assertDontSee('workshop_booking')
            ->assertDontSee('Dodaj do kalendarza');
        $this->assertSame(1, $date->fresh()->seatsLeft());
        Mail::assertQueued(OrderAwaitingPayment::class, 1);
        Mail::assertNotQueued(BookingConfirmed::class);

        $owner = User::factory()->create();
        $this->actingAs($owner)->get(route('admin.workshops.dates.bookings', $date))
            ->assertSee('do zapłaty 220 zł, BLIK na telefon')
            ->assertDontSee('zapłacone 220 zł')
            ->assertSee('Trzymam miejsce do 27.10, 12:00')
            ->assertSee('potwierdź ją w zamówieniu '.$order->number)
            ->assertSee(route('admin.orders.show', $order));
        $this->patch(route('admin.orders.paid', $order));

        $this->assertSame([PaymentStatus::Paid, OrderStatus::Completed], [$order->fresh()->payment_status, $order->fresh()->status]);
        $this->assertSame(BookingStatus::Confirmed, WorkshopBooking::sole()->status);
        Mail::assertQueued(BookingConfirmed::class, 1);
        $this->get(route('workshops.booking.confirmation'))->assertSee('Do zobaczenia w pracowni')->assertDontSee('600 100 200');
    }

    public function test_a_voucher_pays_its_part_and_the_page_asks_for_the_rest(): void
    {
        $voucher = $this->voucher(5000);
        $this->book($this->date(), ['vouchers' => [$voucher->code], 'expected_vouchers' => 5000]);

        $this->assertSame(17000, Order::sole()->amountDue());
        $this->get(route('workshops.booking.confirmation'))->assertSee('170 zł')->assertSee('Voucher pokrywa 50 zł');

        // Booking another date leaves this one and its voucher waiting.
        $this->book($this->date('2026-11-07 11:00'));
        $this->assertSame(0, $voucher->fresh()->balance_minor);
        $this->assertSame([BookingStatus::Held, BookingStatus::Held], WorkshopBooking::query()->orderBy('id')->pluck('status')->all());
    }

    public function test_booking_the_same_date_again_replaces_the_one_that_waits(): void
    {
        $date = $this->date(seats: 1);
        $voucher = $this->voucher(5000);
        $this->book($date, ['vouchers' => [$voucher->code], 'expected_vouchers' => 5000]);

        $this->get(route('workshops.booking.create', $date))
            ->assertSee('Masz już zapis '.Order::sole()->number)
            ->assertSee('Rezerwuję i płacę')
            ->assertDontSee('Ten termin jest już pełny');

        $this->book($date, ['payment_method' => 'bank_transfer', 'vouchers' => [$voucher->code], 'expected_vouchers' => 5000]);
        $this->assertSame([BookingStatus::Released, BookingStatus::Held], WorkshopBooking::query()->orderBy('id')->pluck('status')->all());

        // The replaced order is closed, so its time to pay never runs out with a mail about a missed payment.
        $this->assertSame([PaymentStatus::Failed, PaymentStatus::Pending], Order::query()->orderBy('id')->pluck('payment_status')->all());

        // Someone else still finds the date full.
        $this->flushSession();
        $this->withSession(['booking_notice' => 'Czas na wpłatę minął'])->get(route('workshops.booking.create', $date))
            ->assertSee('Ten termin jest już pełny')->assertSee('Czas na wpłatę minął')->assertDontSee('Masz już zapis');
    }

    public function test_an_unpaid_booking_goes_back_to_the_form_with_a_notice(): void
    {
        $date = $this->date(seats: 1);

        // Before the hourly command closed the order, and after it did.
        foreach ([PaymentStatus::Pending, PaymentStatus::Failed] as $status) {
            $this->book($date);
            $this->travel(25)->hours();
            Order::query()->latest('id')->first()->update(['payment_status' => $status]);

            $this->get(route('workshops.booking.confirmation'))
                ->assertRedirect(route('workshops.booking.create', $date))
                ->assertSessionHas('booking_notice', fn (string $notice) => str_starts_with($notice, 'Czas na wpłatę minął'))
                ->assertSessionMissing('checkout.order');
            $this->get(route('workshops.booking.create', $date))->assertSee('Czas na wpłatę minął')->assertSee('Rezerwuję i płacę');
        }

        $this->book($date);
        $this->actingAs(User::factory()->create());
        $this->get(route('admin.workshops.dates.bookings', $date))->assertSee('klient nie dostanie maila o anulowaniu');
        $this->post(route('admin.workshops.bookings.cancel', WorkshopBooking::query()->latest('id')->first()));
        $this->get(route('workshops.booking.confirmation'))
            ->assertSessionHas('booking_notice', fn (string $notice) => str_starts_with($notice, 'Ten zapis jest już anulowany'));
    }

    public function test_money_confirmed_late_gets_free_seats_or_goes_back(): void
    {
        $date = $this->date(seats: 1);
        $this->book($date);
        $first = Order::sole();
        $this->travel(25)->hours();
        $this->flushSession();
        $this->book($date);
        $second = Order::query()->latest('id')->first();
        $this->travel(25)->hours();

        $this->actingAs(User::factory()->create());
        $this->patch(route('admin.orders.paid', $second));
        $this->patch(route('admin.orders.paid', $first));

        $this->assertSame([BookingStatus::Confirmed, OrderStatus::Completed], [$second->workshopBooking->fresh()->status, $second->fresh()->status]);
        $this->assertSame([BookingStatus::Overbooked, OrderStatus::Problem], [$first->workshopBooking->fresh()->status, $first->fresh()->status]);
        $this->assertStringContainsString('Zwróć wpłatę 220 zł', $first->fresh()->problem_note);
    }

    private function setting(string $key, ?string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function book(WorkshopDate $date, array $overrides = []): void
    {
        $this->post(route('workshops.booking.store', $date), $this->form($overrides))
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('workshops.booking.confirmation'));
    }

    private function date(string $startsAt = '2026-10-31 11:00', int $seats = 3): WorkshopDate
    {
        return WorkshopDate::factory()->create([
            'workshop_code' => 'hand_building',
            'starts_at' => $startsAt,
            'ends_at' => CarbonImmutable::parse($startsAt)->addHours(2),
            'seats' => $seats,
        ]);
    }

    private function voucher(int $amount): Voucher
    {
        return Voucher::factory()->create(['workshop_code' => null, 'seats' => null, 'amount_minor' => $amount, 'balance_minor' => $amount, 'valid_until' => '2027-10-26']);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function form(array $overrides = []): array
    {
        return array_filter([
            'name' => 'Anna Nowak',
            'email' => 'ania@example.com',
            'phone' => '600 100 200',
            'seats' => 1,
            'payment_method' => 'blik_phone',
            'expected_total' => 22000,
            'accept_terms' => '1',
            ...$overrides,
        ], fn (mixed $value) => $value !== null);
    }
}
