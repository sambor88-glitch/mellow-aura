<?php

namespace App\Modules\Checkout\Console;

use App\Modules\Checkout\Actions\ExpireUnpaidOrders;
use Illuminate\Console\Command;

/**
 * Runs every hour from the scheduler and closes the orders whose time to pay ran out (MA-359).
 */
class ExpireUnpaidOrdersCommand extends Command
{
    protected $signature = 'checkout:expire-unpaid-orders';

    protected $description = 'Zamyka zamówienia bez wpłaty po terminie i oddaje odłożone sztuki do sklepu';

    public function handle(ExpireUnpaidOrders $expire): int
    {
        $this->info('Zamknięte zamówienia: '.$expire());

        return self::SUCCESS;
    }
}
