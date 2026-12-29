@props(['order', 'items', 'subtotal', 'shippingLabel', 'kind' => 'shop'])
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="border-collapse: collapse;">
    @foreach ($items as $item)
        <tr>
            <td style="padding: 12px 0; border-top: 1px solid #E2D7C7; vertical-align: top;">
                <div style="font-size: 15px; color: #2F2620;">{{ $item->product_name }}</div>
                <div style="font-size: 13px; color: #726456;">{{ $item->variant_label }}@if ($item->quantity > 1) · {{ $item->quantity }} × {{ $order->money($item->unit_price_gross) }}@endif</div>
                @if ($item->custom_text)
                    <div style="font-size: 13px; color: #5C5043;">{{ __('checkout::mail.items.text') }}: „{{ str_replace("\n", ' / ', $item->custom_text) }}”</div>
                @endif
                @if ($item->custom_glaze)
                    <div style="font-size: 13px; color: #5C5043;">{{ __('checkout::mail.items.glaze') }}: {{ $item->custom_glaze }}</div>
                @endif
                @if ($item->accepted_deviation)
                    <div style="font-size: 13px; color: #5C5043;">{{ __('checkout::mail.items.deviation') }}: {{ $item->accepted_deviation }}</div>
                @endif
            </td>
            <td align="right" style="padding: 12px 0 12px 16px; border-top: 1px solid #E2D7C7; vertical-align: top; white-space: nowrap; font-size: 15px; color: #2F2620;">{{ $order->money($item->total()) }}</td>
        </tr>
    @endforeach
    <tr>
        <td style="padding: 12px 0 2px; border-top: 1px solid #E2D7C7; font-size: 14px; color: #726456;">{{ __('checkout::mail.items.subtotal') }}</td>
        <td align="right" style="padding: 12px 0 2px 16px; border-top: 1px solid #E2D7C7; white-space: nowrap; font-size: 14px; color: #2F2620;">{{ $order->money($subtotal) }}</td>
    </tr>
    @if ($kind === 'shop')
        <tr>
            <td style="padding: 2px 0; font-size: 14px; color: #726456;">{{ __('checkout::mail.items.delivery') }} · {{ $shippingLabel }}</td>
            <td align="right" style="padding: 2px 0 2px 16px; white-space: nowrap; font-size: 14px; color: #2F2620;">{{ $order->shipping_gross > 0 ? $order->money($order->shipping_gross) : __('checkout::mail.items.free') }}</td>
        </tr>
    @endif
    <tr>
        <td style="padding: 10px 0 0; font-size: 16px; color: #2F2620;"><strong>{{ __('checkout::mail.items.total') }}</strong></td>
        <td align="right" style="padding: 10px 0 0 16px; white-space: nowrap; font-family: Georgia, 'Times New Roman', serif; font-size: 20px; color: #2F2620;">{{ $order->money($order->total_gross) }}</td>
    </tr>
    {{-- Amount vouchers paid part of it (MA-211); the rest went through the payment. --}}
    @foreach ($order->vouchers_gross > 0 ? $order->voucherRedemptions()->with('voucher')->get() : [] as $redemption)
        <tr>
            <td style="padding: 6px 0 0; font-size: 14px; color: #726456;">{{ __('checkout::mail.items.voucher') }} {{ $redemption->voucher->code }}</td>
            <td align="right" style="padding: 6px 0 0 16px; white-space: nowrap; font-size: 14px; color: #2F2620;">−&thinsp;{{ $order->money($redemption->amount_minor) }}</td>
        </tr>
    @endforeach
    @if ($order->vouchers_gross > 0)
        <tr>
            <td style="padding: 6px 0 0; font-size: 14px; color: #726456;">{{ __('checkout::mail.items.due') }}</td>
            <td align="right" style="padding: 6px 0 0 16px; white-space: nowrap; font-size: 14px; color: #2F2620;">{{ $order->money($order->amountDue()) }}</td>
        </tr>
    @endif
</table>
