@foreach ($items as $item)
- {!! $item->product_name !!}, {!! $item->variant_label !!}@if ($item->quantity > 1), {{ $item->quantity }} × {{ $order->money($item->unit_price_gross) }}@endif: {{ $order->money($item->total()) }}
@if ($item->custom_text)
  {!! __('checkout::mail.items.text') !!}: „{!! str_replace("\n", ' / ', $item->custom_text) !!}”
@endif
@if ($item->custom_glaze)
  {!! __('checkout::mail.items.glaze') !!}: {!! $item->custom_glaze !!}
@endif
@if ($item->accepted_deviation)
  {!! __('checkout::mail.items.deviation') !!}: {!! $item->accepted_deviation !!}
@endif
@endforeach

{!! __('checkout::mail.items.subtotal') !!}: {{ $order->money($subtotal) }}
@if (($kind ?? 'shop') === 'shop')
{!! __('checkout::mail.items.delivery') !!} · {!! $shippingLabel !!}: {{ $order->shipping_gross > 0 ? $order->money($order->shipping_gross) : __('checkout::mail.items.free') }}
@endif
{!! __('checkout::mail.items.total') !!}: {{ $order->money($order->total_gross) }}
@if ($order->vouchers_gross > 0)
@foreach ($order->voucherRedemptions()->with('voucher')->get() as $redemption)
{!! __('checkout::mail.items.voucher') !!} {!! $redemption->voucher->code !!}: −{{ $order->money($redemption->amount_minor) }}
@endforeach
{!! __('checkout::mail.items.due') !!}: {{ $order->money($order->amountDue()) }}
@endif
