<x-shared::mail.layout
    :title="'Order '.$order->number"
    :preheader="'Waiting for your payment of '.$order->money($order->amountDue()).'. Your order confirmation comes in a separate e-mail.'"
>
    <h1 style="margin: 0 0 12px; font-family: Georgia, 'Times New Roman', serif; font-weight: normal; font-size: 30px; line-height: 1.15; color: #2F2620;">Thank you for your order</h1>
    <p style="margin: 0 0 22px; color: #5C5043;">
        {{ $mailTexts->html('order_awaiting_payment', 'intro', ['numer' => $order->number]) }}
        Once it arrives, you’ll get a second e-mail confirming I’ve accepted your order. That is when our contract is made.
    </p>

    @include('checkout::mail.partials.transfer')

    <div style="margin: 0 0 6px; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #726456;">Your order</div>
    <x-checkout::mail.items :order="$order" :items="$items" :subtotal="$subtotal" :shipping-label="$shippingLabel" :kind="$kind" />

    <div style="margin: 26px 0 6px; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #726456;">{{ $kind === 'shop' ? 'Delivery and payment' : 'Payment' }}</div>
    {{-- A seat on a workshop and a payment for a custom order send no parcel. --}}
    @if ($kind === 'shop')
        <p style="margin: 0; color: #2F2620;">{{ $shippingLabel }}</p>
        <p style="margin: 0; color: #5C5043;">{{ $delivery }}</p>
    @endif
    <p style="margin: 0; color: #5C5043;">{{ $order->name }} · {{ $order->phone }}</p>
    <p style="margin: 0 0 22px; color: #5C5043;">Payment: {{ $order->payment_method->title() }}</p>

    <p style="margin: 0; color: #5C5043;">
        @if ($contactEmail)
            {{ $mailTexts->html('order_awaiting_payment', 'outro', ['numer' => $order->number]) }}
        @else
            A question about your order? Write to me through the shop and give your order number, {{ $order->number }}.
        @endif
    </p>
    <x-shared::mail.signature />

    <x-slot:footer>
        {{ $mailTexts->common('footer') }}<br>
        Summary of order {{ $order->number }} placed in the MellowAura shop.
    </x-slot:footer>
</x-shared::mail.layout>
