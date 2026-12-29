{{-- The plain-text part is never rendered as HTML, so values print raw instead of as HTML entities. --}}
Your order has expired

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
Already sent the money? Write to me through the shop and give your order number, {!! $order->number !!}.
@endif

{!! $mailTexts->signature() !!}

--
{!! $mailTexts->footer() !!}
About order {!! $order->number !!} placed in the MellowAura shop.
