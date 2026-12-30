<?php

namespace App\Modules\Checkout\Models;

use App\Modules\Checkout\Enums\OrderStatus;
use App\Modules\Checkout\Enums\PaymentMethod;
use App\Modules\Checkout\Enums\PaymentStatus;
use App\Modules\Checkout\Support\ShippingMethods;
use App\Modules\CustomOrders\Models\CustomOrderPayment;
use App\Modules\Gifts\Models\VoucherRedemption;
use App\Modules\Shared\Support\Money;
use App\Modules\Workshops\Models\WorkshopBooking;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;

#[Fillable([
    'number', 'status', 'name', 'email', 'phone', 'shipping_method', 'shipping_address', 'delivery_country', 'locker_code', 'tracking_number',
    'shipping_gross', 'total_gross', 'vouchers_gross', 'currency', 'eur_rate', 'eur_rate_on', 'locale', 'payment_method', 'payment_status', 'payment_provider_id', 'payment_due_at', 'stock_reserved', 'paid_at', 'payment_confirmed_by', 'shipped_at', 'completed_at', 'review_requested_at',
    'note', 'gift_message', 'problem_note', 'invoice_nip', 'terms_version', 'terms_accepted_at',
    'ga_client_id', 'ga_session_id', 'analytics_items', 'analytics_ad_user_data', 'analytics_sent_at',
])]
class Order extends Model
{
    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<Withdrawal, $this>
     */
    public function withdrawals(): HasMany
    {
        return $this->hasMany(Withdrawal::class);
    }

    /**
     * The seats this order books on a workshop date, when it was placed from the booking form (Workshops).
     * Such an order has its own confirmation page and never touches the cart.
     *
     * @return HasOne<WorkshopBooking, $this>
     */
    public function workshopBooking(): HasOne
    {
        return $this->hasOne(WorkshopBooking::class);
    }

    /**
     * The custom order this order pays for, when it was placed from a payment link (CustomOrders, MA-144).
     * Such an order has its own confirmation page and never touches the cart.
     *
     * @return HasOne<CustomOrderPayment, $this>
     */
    public function customOrderPayment(): HasOne
    {
        return $this->hasOne(CustomOrderPayment::class);
    }

    /**
     * What amount vouchers paid of this order, each use with its voucher (MA-211).
     *
     * @return HasMany<VoucherRedemption, $this>
     */
    public function voucherRedemptions(): HasMany
    {
        return $this->hasMany(VoucherRedemption::class)->orderBy('id');
    }

    /**
     * What is paid through the gateway or by transfer: the total less what vouchers paid (MA-211).
     */
    public function amountDue(): int
    {
        return $this->total_gross - $this->vouchers_gross;
    }

    /**
     * Whether an order Kasia confirms herself still waits past its time to pay (MA-359).
     */
    public function isOverdue(): bool
    {
        return $this->payment_method->isManual() && $this->payment_status === PaymentStatus::Pending && (bool) $this->payment_due_at?->isPast();
    }

    /**
     * An order by BLIK to phone or bank transfer closed without the money: too late, or ordered once more. Money that
     * comes anyway still counts (Actions\ConfirmManualPayment).
     */
    public function isExpired(): bool
    {
        return $this->payment_method->isManual() && $this->payment_status === PaymentStatus::Failed;
    }

    /**
     * Until when the order waits for the money, in the language of the page or the mail.
     */
    public function paymentDueLabel(): ?string
    {
        return $this->payment_due_at?->locale(app()->getLocale())->isoFormat('dddd, D MMMM, HH:mm');
    }

    /**
     * Where the payment stands, for the panel.
     */
    public function paymentLabel(): string
    {
        return $this->isExpired() ? 'Wygasło bez wpłaty' : $this->payment_status->label();
    }

    /**
     * The pieces from the shelf, counted per variant and in id order, so two orders lock shared variants the same way.
     * What is made to order takes nothing from the shelf.
     *
     * @return Collection<int, int> quantity by variant id
     */
    public function shelfPieces(): Collection
    {
        return $this->items()->where('is_made_to_order', false)->whereNotNull('product_variant_id')->get()
            ->groupBy('product_variant_id')
            ->map(fn (Collection $items) => (int) $items->sum('quantity'))
            ->sortKeys();
    }

    /**
     * An amount from this order — its total, delivery, an item — in the currency it was paid in.
     */
    public function money(int $amount): string
    {
        return Money::format($amount, $this->currency ?? 'PLN');
    }

    /**
     * The confirmation of this order, signed for a day (MA-219). Przelewy24 sends the customer back to it, often
     * from the bank's app in another browser, where the session knows nothing of the order. The signature alone
     * shows the number and the payment status, never the customer's details.
     */
    public function confirmationUrl(): string
    {
        return URL::temporarySignedRoute('checkout.confirmation', now()->addDay(), ['order' => $this->number]);
    }

    /**
     * Whether something goes out in a parcel. An order of vouchers sent as PDFs has nothing to wrap or wait for.
     */
    public function sendsParcel(): bool
    {
        return $this->shipping_method !== ShippingMethods::EMAIL;
    }

    /**
     * Where the customer follows her parcel. Every parcel goes with InPost, to a locker or by courier.
     */
    public function trackingUrl(): ?string
    {
        return $this->tracking_number ? 'https://inpost.pl/sledzenie-przesylek?number='.rawurlencode($this->tracking_number) : null;
    }

    /**
     * Some pieces were already gone from the shelf when the payment came in.
     */
    public function hasShortage(): bool
    {
        return $this->items()->where('missing_quantity', '>', 0)->exists();
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'shipping_address' => 'array',
            'eur_rate' => 'decimal:4',
            'eur_rate_on' => 'date',
            'shipping_gross' => 'integer',
            'total_gross' => 'integer',
            'vouchers_gross' => 'integer',
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_due_at' => 'immutable_datetime',
            'stock_reserved' => 'boolean',
            'paid_at' => 'datetime',
            'shipped_at' => 'datetime',
            'completed_at' => 'datetime',
            'review_requested_at' => 'datetime',
            'terms_accepted_at' => 'datetime',
            'analytics_items' => 'array',
            'analytics_ad_user_data' => 'boolean',
            'analytics_sent_at' => 'datetime',
        ];
    }
}
