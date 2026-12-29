@use('App\Modules\Checkout\Enums\PaymentMethod')
{{-- How to send the money by BLIK to phone or bank transfer, in the language of the mail (MA-359). --}}
@if ($transfer)
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px;">
        <tr>
            <td style="background: #F7F2EA; border: 1px solid #E2D7C7; border-radius: 4px; padding: 14px 16px; font-size: 14.5px; line-height: 1.7; color: #2F2620;">
                <div style="margin: 0 0 4px; font-size: 11px; letter-spacing: 2px; text-transform: uppercase; color: #726456;">{{ __('checkout::checkout.'.($order->payment_method === PaymentMethod::PhoneTransfer ? 'blik_phone_details' : 'transfer_details')) }}</div>
                @if ($order->payment_method === PaymentMethod::PhoneTransfer)
                    {{ __('checkout::checkout.blik_phone_how') }}<br>
                @endif
                @foreach ($transfer as $label => $detail)
                    {{ __('checkout::checkout.'.$label) }}: {{ $detail['shown'] }}<br>
                @endforeach
                @if ($order->payment_due_at)
                    <strong>{{ __('checkout::checkout.pay_until', ['date' => $order->paymentDueLabel()]) }}</strong><br>
                @endif
                <span style="color: #5C5043;">{{ __('checkout::mail.after_transfer.'.($kind === 'shop' && ! $parcel ? 'pdf' : $kind)) }}</span>
            </td>
        </tr>
    </table>
@endif
