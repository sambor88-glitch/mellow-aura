{{-- On „Na dziś” only when there is something to say: from 80% of the limit, or with last year's limit still in use. --}}
<x-sales-limit::notice :summary="app(\App\Modules\SalesLimit\Support\SalesCounter::class)->summary(\App\Modules\SalesLimit\Support\Quarter::current())" link />
