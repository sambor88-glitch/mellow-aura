{{-- The plain-text part is never rendered as HTML, so values print raw instead of as HTML entities. --}}
Zamówienie wygasło

{!! $mailTexts->text('order_expired', 'intro', ['numer' => $order->number]) !!}

{!! __('checkout::mail.expired_next.'.$kind) !!}
@if ($order->vouchers_gross > 0)
{!! __('checkout::mail.expired_voucher', ['amount' => $order->money($order->vouchers_gross)]) !!}
@endif
@if ($nextUrl)

{!! __('checkout::mail.expired_button.'.$kind) !!}: {!! $nextUrl !!}
@endif

@if ($contactEmail)
{!! $mailTexts->text('order_expired', 'outro', ['numer' => $order->number]) !!}
@else
Pieniądze już wyszły? Napisz do mnie przez stronę sklepu i podaj numer {!! $order->number !!}.
@endif

{!! $mailTexts->signature() !!}

--
{!! $mailTexts->footer() !!}
Informacja o zamówieniu {!! $order->number !!} złożonym w sklepie MellowAura.
