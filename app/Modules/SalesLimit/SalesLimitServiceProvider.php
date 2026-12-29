<?php

namespace App\Modules\SalesLimit;

use App\Modules\Admin\Support\Search\PanelSearch;
use App\Modules\Checkout\Events\OrderPaid;
use App\Modules\SalesLimit\Listeners\CheckLimitAfterPayment;
use App\Modules\SalesLimit\Support\Search\SalesLimitSearch;
use App\Modules\Shared\ModuleServiceProvider;
use Illuminate\Support\Facades\Event;

class SalesLimitServiceProvider extends ModuleServiceProvider
{
    public function register(): void
    {
        $this->callAfterResolving(PanelSearch::class, fn (PanelSearch $search) => $search->add(new SalesLimitSearch));
    }

    public function boot(): void
    {
        parent::boot();

        Event::listen(OrderPaid::class, CheckLimitAfterPayment::class);
    }
}
