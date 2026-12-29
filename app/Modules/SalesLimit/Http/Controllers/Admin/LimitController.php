<?php

namespace App\Modules\SalesLimit\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\SalesLimit\Actions\WarnAboutLimit;
use App\Modules\SalesLimit\Http\Requests\Admin\SaveLimitRequest;
use App\Modules\SalesLimit\Models\SalesLimit;
use App\Modules\SalesLimit\Support\Quarter;
use Illuminate\Http\RedirectResponse;

/**
 * The limits by the day they start to apply. A saved one changes only its amount; a wrong date is removed and typed
 * again. The first one stays, so every quarter has a limit. A lower limit may already be reached, hence the check.
 */
class LimitController extends Controller
{
    public function store(SaveLimitRequest $request, WarnAboutLimit $warnAboutLimit): RedirectResponse
    {
        SalesLimit::query()->create(['valid_from' => $request->validated('valid_from'), 'amount' => $request->grosze()]);
        $warnAboutLimit(Quarter::current());

        return $this->back('Limit zapisany. Wcześniejsze kwartały mają swój.');
    }

    public function update(SaveLimitRequest $request, SalesLimit $limit, WarnAboutLimit $warnAboutLimit): RedirectResponse
    {
        $limit->update(['amount' => $request->grosze()]);
        $warnAboutLimit(Quarter::current());

        return $this->back('Kwota limitu poprawiona.');
    }

    public function destroy(SalesLimit $limit): RedirectResponse
    {
        if ($limit->valid_from->toDateString() <= Quarter::FIRST_DAY) {
            return $this->back('Pierwszego limitu nie usunę — popraw jego kwotę.');
        }

        $limit->delete();

        return $this->back('Limit usunięty. Liczy się poprzedni.');
    }

    private function back(string $status): RedirectResponse
    {
        return to_route('admin.sales-limit.index')->withFragment('limity')->with('panel_status', $status);
    }
}
