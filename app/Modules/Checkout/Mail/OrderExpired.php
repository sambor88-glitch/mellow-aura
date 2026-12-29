<?php

namespace App\Modules\Checkout\Mail;

use App\Modules\Checkout\Mail\Concerns\InOrderLanguage;
use App\Modules\Checkout\Models\Order;
use App\Modules\Checkout\Support\OrderSummary;
use App\Modules\Checkout\Support\SampleOrder;
use App\Modules\Settings\Settings;
use App\Modules\Shared\Mail\EditableTexts;
use App\Modules\Shared\Mail\HasEditableTexts;
use App\Modules\Shared\Mail\MailTexts;
use App\Modules\Shared\Mail\QueuedMail;
use Illuminate\Mail\Mailables\Address;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Sent when the time to pay by BLIK to phone or bank transfer ran out (MA-359): the order is closed, nothing should be
 * paid now, and the way back is to order again — or to write, if the money is already on its way. A seat on a workshop
 * and a payment for a custom order get their own sentence on what to do next.
 */
class OrderExpired extends QueuedMail implements HasEditableTexts
{
    use InOrderLanguage;

    public function __construct(public Order $order)
    {
        $this->inOrderLanguage($order);
    }

    public static function editableTexts(): EditableTexts
    {
        return new EditableTexts(
            key: 'order_expired',
            label: 'Zamówienie wygasło — brak wpłaty',
            when: 'Gdy minie czas na BLIK-a na telefon albo przelew, a wpłaty nie zaznaczysz w panelu.',
            lang: 'checkout::mail-texts.order_expired',
            placeholders: ['numer' => 'numer zamówienia'],
            locales: ['pl', 'en'],
        );
    }

    public static function sample(string $locale): self
    {
        return new self(SampleOrder::make($locale));
    }

    public function description(): string
    {
        return 'Wygasłe zamówienie '.$this->order->number;
    }

    public function envelope(): Envelope
    {
        $contact = app(Settings::class)->get('contact_email');

        return new Envelope(
            subject: app(MailTexts::class)->text('order_expired', 'subject', ['numer' => $this->order->number]),
            replyTo: $contact ? [new Address($contact, __('checkout::mail.from'))] : [],
        );
    }

    public function content(): Content
    {
        $summary = app(OrderSummary::class)->for($this->order);

        return new Content(
            view: $this->template('order-expired'),
            text: $this->template('order-expired-text'),
            with: [
                ...$summary,
                'nextUrl' => match ($summary['kind']) {
                    'shop' => route('shop.index'),
                    'workshop' => route('workshops.index'),
                    default => null,
                },
            ],
        );
    }
}
