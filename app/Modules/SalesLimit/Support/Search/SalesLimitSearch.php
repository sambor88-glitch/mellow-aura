<?php

namespace App\Modules\SalesLimit\Support\Search;

use App\Modules\Admin\Support\Search\PanelSearch;
use App\Modules\Admin\Support\Search\SearchProvider;
use App\Modules\Admin\Support\Search\SearchResult;

/**
 * The two forms of „Limit sprzedaży” in the panel search. The screen itself is found by the menu's search.
 */
final class SalesLimitSearch implements SearchProvider
{
    /** Field id => [label, more words it is found by]. */
    private const FIELDS = [
        'new-sale-amount' => ['Dopisz sprzedaż poza sklepem', 'gotowka sumup warsztat wypal kwartal nierejestrowana'],
        'new-limit-amount' => ['Kwota limitu sprzedaży', 'kwartal nierejestrowana dzialalnosc minimalne wynagrodzenie 225'],
    ];

    public function group(): string
    {
        return 'Ustawienia';
    }

    public function screen(): string
    {
        return 'admin.sales-limit.index';
    }

    public function search(string $term, int $limit): iterable
    {
        foreach (self::FIELDS as $id => [$label, $words]) {
            if (PanelSearch::matches($term, $label, $words)) {
                yield new SearchResult(
                    title: $label,
                    url: route('admin.sales-limit.index').'#'.$id,
                    route: 'admin.sales-limit.index',
                    detail: 'Sprzedaż → Limit sprzedaży',
                    icon: '⚙',
                );
            }
        }
    }
}
