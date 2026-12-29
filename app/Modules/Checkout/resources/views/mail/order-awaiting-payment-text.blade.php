{{-- The plain-text part is never rendered as HTML, so values print raw instead of as HTML entities. --}}
Dziękuję za zamówienie

{!! $mailTexts->text('order_awaiting_payment', 'intro', ['numer' => $order->number]) !!} Gdy wpłata dotrze, dostaniesz drugi mail — potwierdzenie przyjęcia zamówienia do realizacji. Z tą chwilą zawieramy umowę.
@include('checkout::mail.partials.transfer-text')

TWOJE ZAMÓWIENIE
@include('checkout::mail.partials.items-text')

{!! $kind === 'shop' ? 'DOSTAWA I PŁATNOŚĆ' : 'PŁATNOŚĆ' !!}
@if ($kind === 'shop')
{!! $shippingLabel !!}
{!! $delivery !!}
@endif
{!! $order->name !!} · {!! $order->phone !!}
Płatność: {!! $order->payment_method->label() !!}

@if ($contactEmail)
{!! $mailTexts->text('order_awaiting_payment', 'outro', ['numer' => $order->number]) !!}
@else
Masz pytanie o zamówienie? Napisz do mnie przez stronę sklepu i podaj numer {!! $order->number !!}.
@endif

{!! $mailTexts->signature() !!}

--
{!! $mailTexts->footer() !!}
Podsumowanie zamówienia {!! $order->number !!} złożonego w sklepie MellowAura.
