<?php

namespace App\Modules\Monitoring\Actions;

use App\Modules\Monitoring\Support\Alerts;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * Tells the outside check that the scheduler is alive, after every minute the scheduler's own check went well.
 * The outside service raises the alarm when the pings stop, even when the whole server is down.
 *
 * A ping that does not go through means that service is down or its address is wrong, while the shop works.
 * It raises an alert at most once a day: a heartbeat deleted in Forge must not send a mail every hour (MA-358).
 */
class PingHeartbeat
{
    public function __construct(private Alerts $alerts) {}

    public function __invoke(): void
    {
        $url = (string) config('monitoring.heartbeat_url');

        if ($url === '') {
            return;
        }

        try {
            $response = Http::connectTimeout(10)->timeout(10)->get($url);

            if ($response->successful()) {
                return;
            }

            $problem = 'Odpowiedź: '.$response->status().' '.$response->reason();
        } catch (Throwable $exception) {
            $problem = 'Brak połączenia: '.Str::limit($exception->getMessage(), 300);
        }

        $this->alerts->send(
            key: 'heartbeat-ping',
            subject: 'Heartbeat nie przyjmuje sygnału z harmonogramu',
            // Only the host: the rest of the address is the heartbeat's own key.
            details: implode("\n", [
                'Usługa: '.(parse_url($url, PHP_URL_HOST) ?: 'nieprawidłowy adres w MONITORING_HEARTBEAT_URL'),
                $problem,
                'Kiedy: '.now()->format('Y-m-d H:i:s'),
                '',
                'Sklep działa normalnie. Nie działa zewnętrzny monitoring albo jego adres.',
                'Odpowiedź 404 znaczy zwykle, że heartbeat w Forge został usunięty albo adres jest błędny.',
                'Co zrobić: Forge → Heartbeats, potem MONITORING_HEARTBEAT_URL w Environment i Deploy.',
                'Pusta zmienna wyłącza heartbeat.',
                '',
                'Ten alert przychodzi najwyżej raz na dobę.',
            ]),
            repeatAfterMinutes: (int) config('monitoring.heartbeat_repeat_after_minutes'),
        );
    }
}
