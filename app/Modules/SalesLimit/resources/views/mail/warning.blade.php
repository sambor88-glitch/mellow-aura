<x-shared::mail.layout :title="$headline" :preheader="$sums">
    <h1 style="margin: 0 0 12px; font-family: Georgia, 'Times New Roman', serif; font-weight: normal; font-size: 28px; line-height: 1.15; color: #2F2620;">{{ $headline }}</h1>
    <p style="margin: 0 0 22px; color: #5C5043;">{{ $sums }}</p>

    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin: 0 0 24px;">
        <tr>
            <td style="background: #F7ECE9; border: 1px solid #E0C3BC; border-radius: 4px; padding: 14px 16px; font-size: 14.5px; line-height: 1.6; color: #7A3A2E;">{{ $advice }}</td>
        </tr>
    </table>

    <table role="presentation" cellpadding="0" cellspacing="0" border="0">
        <tr>
            <td style="background: #2F2620; border-radius: 999px;">
                <a href="{{ $url }}" style="display: inline-block; padding: 13px 26px; font-size: 14px; color: #F7F2EA; text-decoration: none;">Zobacz, co się złożyło na kwotę</a>
            </td>
        </tr>
    </table>

    <x-slot:footer>
        Powiadomienie ze sklepu MellowAura. Wysyłam je na adres kontaktowy z ustawień panelu, raz przy 80% i raz przy 100% limitu.
    </x-slot:footer>
</x-shared::mail.layout>
