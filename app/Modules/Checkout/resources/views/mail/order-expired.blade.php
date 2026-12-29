<x-shared::mail.layout
    :title="'Zamówienie '.$order->number"
    :preheader="$mailTexts->text('order_expired', 'intro', ['numer' => $order->number])"
>
    <h1 style="margin: 0 0 12px; font-family: Georgia, 'Times New Roman', serif; font-weight: normal; font-size: 30px; line-height: 1.15; color: #2F2620;">Zamówienie wygasło</h1>
    <p style="margin: 0 0 14px; color: #2F2620;">{{ $mailTexts->html('order_expired', 'intro', ['numer' => $order->number]) }}</p>
    <p style="margin: 0 0 14px; color: #5C5043;">
        {{ __('checkout::mail.expired_next.'.$kind) }}
        @if ($order->vouchers_gross > 0)
            {{ __('checkout::mail.expired_voucher', ['amount' => $order->money($order->vouchers_gross)]) }}
        @endif
    </p>
    @if ($nextUrl)
        <table role="presentation" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 22px;">
            <tr>
                <td style="background: #2F2620; border-radius: 999px;">
                    <a href="{{ $nextUrl }}" style="display: inline-block; padding: 13px 26px; font-size: 14px; color: #F7F2EA; text-decoration: none;">{{ __('checkout::mail.expired_button.'.$kind) }}</a>
                </td>
            </tr>
        </table>
    @endif
    <p style="margin: 0 0 4px; color: #5C5043;">
        @if ($contactEmail)
            {{ $mailTexts->html('order_expired', 'outro', ['numer' => $order->number]) }}
        @else
            Pieniądze już wyszły? Napisz do mnie przez stronę sklepu i podaj numer {{ $order->number }}.
        @endif
    </p>
    <x-shared::mail.signature />

    <x-slot:footer>
        {{ $mailTexts->common('footer') }}<br>
        Informacja o zamówieniu {{ $order->number }} złożonym w sklepie MellowAura.
    </x-slot:footer>
</x-shared::mail.layout>
