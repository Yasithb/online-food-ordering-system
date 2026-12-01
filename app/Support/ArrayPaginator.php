<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Paginates a list that was returned by a SOAP operation, keeping the
 * current query string (search, filters) in the page links.
 */
class ArrayPaginator
{
    public static function paginate(iterable $items, int $perPage, Request $request): LengthAwarePaginator
    {
        $items = collect($items)->values();
        $page = max(1, (int) $request->query('page', 1));

        return new LengthAwarePaginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->except('page')]
        );
    }
}
