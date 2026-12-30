@use('App\Modules\Checkout\Enums\PaymentMethod')
@if ($transfer)

{!! mb_strtoupper(__('checkout::checkout.'.($order->payment_method === PaymentMethod::PhoneTransfer ? 'blik_phone_details' : 'transfer_details'))) !!}
@if ($order->payment_method === PaymentMethod::PhoneTransfer)
{!! __('checkout::checkout.blik_phone_how') !!}
@endif
@foreach ($transfer as $label => $detail)
{!! __('checkout::checkout.'.$label) !!}: {!! $detail['shown'] !!}
@endforeach
@if ($order->payment_due_at)
{!! __('checkout::checkout.pay_until', ['date' => $order->paymentDueLabel()]) !!}
@endif
{!! __('checkout::mail.after_transfer.'.($kind === 'shop' && ! $parcel ? 'pdf' : $kind)) !!}
@endif
