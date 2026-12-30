<?php

namespace App\Modules\SalesLimit\Actions;

use App\Modules\SalesLimit\Enums\LimitLevel;
use App\Modules\SalesLimit\Mail\SalesLimitWarning;
use App\Modules\SalesLimit\Support\Quarter;
use App\Modules\SalesLimit\Support\SalesCounter;
use App\Modules\Settings\Settings;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Mails Kasia when a quarter's sales reach 80% and 100% of the limit, once for each. The row in sales_limit_notices is
 * unique, so of two payments at the same moment only one sends the mail. A sale that jumps over both sends the stronger
 * mail alone. Call it after anything that raises the sum; a problem here is reported and never stops the caller.
 */
class WarnAboutLimit
{
    public function __construct(private SalesCounter $counter, private Settings $settings) {}

    public function __invoke(Quarter $quarter): void
    {
        rescue(function () use ($quarter) {
            $summary = $this->counter->summary($quarter);
            $owner = $this->settings->get('contact_email');

            // Without an address nothing is marked as sent, so the mail goes out with the first sale after she fills it in.
            if ($summary->level() === LimitLevel::Safe || ! $owner) {
                return;
            }

            DB::transaction(function () use ($summary, $owner) {
                $level = $summary->level();
                $isNew = $this->remember($summary->quarter, $level);

                if ($level === LimitLevel::Reached) {
                    $this->remember($summary->quarter, LimitLevel::Near);
                }

                if ($isNew) {
                    Mail::to($owner)->send(new SalesLimitWarning($summary->quarter->key(), $level, $summary->total(), $summary->limit));
                }
            });
        });
    }

    private function remember(Quarter $quarter, LimitLevel $level): bool
    {
        return DB::table('sales_limit_notices')->insertOrIgnore([
            'quarter' => $quarter->key(),
            'threshold' => $level->value,
            'created_at' => now(),
        ]) === 1;
    }
}
