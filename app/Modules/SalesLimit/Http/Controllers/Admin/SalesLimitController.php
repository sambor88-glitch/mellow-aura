<?php

namespace App\Modules\SalesLimit\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SalesLimit\Models\SalesLimit;
use App\Modules\SalesLimit\Support\Quarter;
use App\Modules\SalesLimit\Support\SalesCounter;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * „Limit sprzedaży” (MA-360): one quarter's sales against the limit, what was sold outside the shop, and the limits.
 */
class SalesLimitController extends Controller
{
    public function __invoke(Request $request, SalesCounter $counter): View
    {
        $quarter = Quarter::fromKey($request->query('kwartal'));

        return view('sales-limit::admin.index', [
            'summary' => $counter->summary($quarter),
            'sales' => $counter->outsideSales($quarter)->orderByDesc('sold_on')->orderByDesc('id')->get(),
            'limits' => SalesLimit::query()->orderByDesc('valid_from')->get(),
        ]);
    }
}
