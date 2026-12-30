{{-- The plain-text part is never rendered as HTML, so values print raw instead of as HTML entities. --}}
Thank you for your order

{!! $mailTexts->text('order_awaiting_payment', 'intro', ['numer' => $order->number]) !!} Once it arrives, you’ll get a second e-mail confirming I’ve accepted your order. That is when our contract is made.
@include('checkout::mail.partials.transfer-text')

YOUR ORDER
@include('checkout::mail.partials.items-text')

{!! $kind === 'shop' ? 'DELIVERY AND PAYMENT' : 'PAYMENT' !!}
@if ($kind === 'shop')
{!! $shippingLabel !!}
{!! $delivery !!}
@endif
{!! $order->name !!} · {!! $order->phone !!}
Payment: {!! $order->payment_method->title() !!}

@if ($contactEmail)
{!! $mailTexts->text('order_awaiting_payment', 'outro', ['numer' => $order->number]) !!}
@else
A question about your order? Write to me through the shop and give your order number, {!! $order->number !!}.
@endif

{!! $mailTexts->signature() !!}

--
{!! $mailTexts->footer() !!}
Summary of order {!! $order->number !!} placed in the MellowAura shop.
