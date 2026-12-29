<?php

namespace App\Modules\SalesLimit\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SalesLimit\Actions\WarnAboutLimit;
use App\Modules\SalesLimit\Http\Requests\Admin\SaveOutsideSaleRequest;
use App\Modules\SalesLimit\Models\OutsideSale;
use App\Modules\SalesLimit\Support\Quarter;
use Illuminate\Http\RedirectResponse;

/**
 * Sales outside the shop. After saving, the screen opens the quarter the sale belongs to, which may not be the one she
 * was looking at.
 */
class OutsideSaleController extends Controller
{
    public function store(SaveOutsideSaleRequest $request, WarnAboutLimit $warnAboutLimit): RedirectResponse
    {
        $sale = OutsideSale::query()->create($request->sale());
        $quarter = Quarter::of($sale->sold_on);
        $warnAboutLimit($quarter);

        return $this->back($quarter, 'Dopisane do limitu: '.$quarter->label().'.');
    }

    public function update(SaveOutsideSaleRequest $request, OutsideSale $sale, WarnAboutLimit $warnAboutLimit): RedirectResponse
    {
        $sale->update($request->sale());
        $quarter = Quarter::of($sale->sold_on);
        $warnAboutLimit($quarter);

        return $this->back($quarter, 'Poprawione. Suma jest już przeliczona.');
    }

    public function destroy(OutsideSale $sale): RedirectResponse
    {
        $sale->delete();

        return $this->back(Quarter::of($sale->sold_on), 'Usunięte. Suma jest już przeliczona.');
    }

    private function back(Quarter $quarter, string $status): RedirectResponse
    {
        return to_route('admin.sales-limit.index', $quarter->isCurrent() ? [] : ['kwartal' => $quarter->key()])
            ->withFragment('poza-sklepem')
            ->with('panel_status', $status);
    }
}
