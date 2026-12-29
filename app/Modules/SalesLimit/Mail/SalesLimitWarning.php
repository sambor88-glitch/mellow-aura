<?php

namespace App\Modules\SalesLimit\Mail;

use App\Modules\SalesLimit\Enums\LimitLevel;
use App\Modules\SalesLimit\Support\Quarter;
use App\Modules\Shared\Mail\QueuedMail;
use App\Modules\Shared\Support\Money;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Tells Kasia that a quarter's sales came close to the limit, or reached it (MA-360). It keeps the amounts of that moment.
 */
class SalesLimitWarning extends QueuedMail
{
    public function __construct(public string $quarterKey, public LimitLevel $level, public int $total, public int $limit) {}

    public function description(): string
    {
        return 'Powiadomienie dla Ciebie o limicie sprzedaży — '.Quarter::fromKey($this->quarterKey)->label();
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->headline());
    }

    public function content(): Content
    {
        $exceeded = $this->total > $this->limit;

        return new Content(
            view: 'sales-limit::mail.warning',
            text: 'sales-limit::mail.warning-text',
            with: [
                'headline' => $this->headline(),
                'sums' => 'Od początku kwartału sprzedałaś za '.Money::format($this->total).'. Limit działalności nierejestrowanej to '.Money::format($this->limit).' na kwartał'
                    .($exceeded ? ', więc jesteś '.Money::format($this->total - $this->limit).' ponad nim.' : ', więc zostało '.Money::format($this->limit - $this->total).'.'),
                'advice' => match (true) {
                    $exceeded => 'Po przekroczeniu limitu trzeba zarejestrować firmę: masz 7 dni od dnia przekroczenia na wniosek w CEIDG. Potwierdź z księgową, co i kiedy złożyć.',
                    $this->level === LimitLevel::Reached => 'Limit jest wykorzystany co do grosza. Następna sprzedaż go przekroczy, a wtedy trzeba zarejestrować firmę: masz 7 dni od dnia przekroczenia na wniosek w CEIDG. Potwierdź z księgową, co dalej.',
                    default => 'Po przekroczeniu limitu trzeba zarejestrować firmę: jest na to 7 dni od dnia przekroczenia (wniosek w CEIDG). Zaplanuj sprzedaż do końca kwartału i potwierdź z księgową, co wybrać.',
                },
                'url' => route('admin.sales-limit.index', ['kwartal' => $this->quarterKey]),
            ],
        );
    }

    private function headline(): string
    {
        $quarter = Quarter::fromKey($this->quarterKey)->label();

        return match (true) {
            $this->total > $this->limit => 'Limit sprzedaży przekroczony — '.$quarter,
            $this->level === LimitLevel::Reached => 'Limit sprzedaży wykorzystany — '.$quarter,
            default => 'Zbliżasz się do limitu sprzedaży — '.$quarter,
        };
    }
}
