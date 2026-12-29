<x-shared::mail.layout
    :title="'Zamówienie '.$order->number"
    :preheader="'Czekam na płatność '.$order->money($order->amountDue()).'. Potwierdzenie przyjęcia do realizacji przyjdzie w osobnym mailu.'"
>
    <h1 style="margin: 0 0 12px; font-family: Georgia, 'Times New Roman', serif; font-weight: normal; font-size: 30px; line-height: 1.15; color: #2F2620;">Dziękuję za zamówienie</h1>
    <p style="margin: 0 0 22px; color: #5C5043;">
        {{ $mailTexts->html('order_awaiting_payment', 'intro', ['numer' => $order->number]) }}
        Gdy wpłata dotrze, dostaniesz drugi mail — potwierdzenie przyjęcia zamówienia do realizacji. Z tą chwilą zawieramy umowę.
    </p>

    @include('checkout::mail.partials.transfer')

    <div style="margin: 0 0 6px; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #726456;">Twoje zamówienie</div>
    <x-checkout::mail.items :order="$order" :items="$items" :subtotal="$subtotal" :shipping-label="$shippingLabel" :kind="$kind" />

    <div style="margin: 26px 0 6px; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #726456;">{{ $kind === 'shop' ? 'Dostawa i płatność' : 'Płatność' }}</div>
    {{-- A seat on a workshop and a payment for a custom order send no parcel. --}}
    @if ($kind === 'shop')
        <p style="margin: 0; color: #2F2620;">{{ $shippingLabel }}</p>
        <p style="margin: 0; color: #5C5043;">{{ $delivery }}</p>
    @endif
    <p style="margin: 0; color: #5C5043;">{{ $order->name }} · {{ $order->phone }}</p>
    <p style="margin: 0 0 22px; color: #5C5043;">Płatność: {{ $order->payment_method->label() }}</p>

    <p style="margin: 0; color: #5C5043;">
        @if ($contactEmail)
            {{ $mailTexts->html('order_awaiting_payment', 'outro', ['numer' => $order->number]) }}
        @else
            Masz pytanie o zamówienie? Napisz do mnie przez stronę sklepu i podaj numer {{ $order->number }}.
        @endif
    </p>
    <x-shared::mail.signature />

    <x-slot:footer>
        {{ $mailTexts->common('footer') }}<br>
        Podsumowanie zamówienia {{ $order->number }} złożonego w sklepie MellowAura.
    </x-slot:footer>
</x-shared::mail.layout>
