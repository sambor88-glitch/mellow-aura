<?php

namespace App\Modules\Checkout\Support;

use App\Modules\Checkout\Models\Order;
use App\Modules\Checkout\Models\OrderItem;
use App\Modules\Settings\Settings;
use Illuminate\Support\Collection;

/**
 * What the order e-mails show, built from the order's own copies of names and prices,
 * so a later change in the shop never rewrites a sent confirmation.
 */
class OrderSummary
{
    public function __construct(private Settings $settings, private ShippingMethods $shipping, private TransferDetails $transfer) {}

    /**
     * @return array{
     *     order: Order,
     *     items: Collection<int, OrderItem>,
     *     missing: Collection<int, OrderItem>,
     *     refund: int,
     *     nothingLeft: bool,
     *     transfer: array<string, array{shown: string, copy: string}>,
     *     kind: 'shop'|'workshop'|'custom_order',
     *     subtotal: int,
     *     shippingLabel: string,
     *     parcel: bool,
     *     delivery: string,
     *     contactEmail: ?string,
     *     contactPhone: ?string,
     *     city: ?string,
     * }
     */
    public function for(Order $order): array
    {
        $items = $order->items->sortBy('id')->values();
        $missing = $items->filter(fn (OrderItem $item) => $item->missing_quantity > 0)->values();
        // Gift wrapping has no product and no text, so on its own it is nothing to send.
        $toSend = $items->filter(fn (OrderItem $item) => $item->quantity > $item->missing_quantity && ($item->product_variant_id !== null || $item->custom_text !== null));
        $nothingLeft = $missing->isNotEmpty() && $toSend->isEmpty();

        return [
            'order' => $order,
            'items' => $items,
            'missing' => $missing,
            // What comes back for the pieces someone else bought first; the whole payment when nothing is left to send.
            'refund' => $nothingLeft ? $order->total_gross : (int) $missing->sum(fn (OrderItem $item) => $item->unit_price_gross * $item->missing_quantity),
            'nothingLeft' => $nothingLeft,
            // Where to send the money for a BLIK to phone or a bank transfer; empty when an operator takes it.
            'transfer' => $this->transfer->for($order),
            // A seat on a workshop and a payment for a custom order are no parcel and no PDF.
            'kind' => match (true) {
                $order->workshopBooking()->exists() => 'workshop',
                $order->customOrderPayment()->exists() => 'custom_order',
                default => 'shop',
            },
            'subtotal' => (int) $items->sum(fn (OrderItem $item) => $item->total()),
            'shippingLabel' => $this->shipping->label($order->shipping_method),
            'parcel' => $order->sendsParcel(),
            'delivery' => $this->delivery($order),
            'contactEmail' => $this->settings->get('contact_email'),
            'contactPhone' => $this->settings->get('contact_phone'),
            'city' => $this->settings->get('footer_city'),
        ];
    }

    /**
     * Where the parcel goes, in the words the checkout used and in the language the summary is read in. Never the studio address:
     * the place for a pickup goes out in a separate message.
     */
    private function delivery(Order $order): string
    {
        $address = array_filter((array) $order->shipping_address);

        if (isset($address['street'], $address['postal_code'], $address['city'])) {
            return $address['street'].', '.$address['postal_code'].' '.$address['city'];
        }

        return match ($order->shipping_method) {
            ShippingMethods::EMAIL => __('checkout::mail.delivery.email', ['email' => $order->email]),
            'parcel_locker' => $order->locker_code
                ? __('checkout::mail.delivery.locker', ['code' => $order->locker_code])
                // Only orders from before the code became required (MA-248) have no locker.
                : __('checkout::mail.delivery.locker_to_agree'),
            'courier' => __('checkout::mail.delivery.courier'),
            default => __('checkout::mail.delivery.pickup'),
        };
    }
}
