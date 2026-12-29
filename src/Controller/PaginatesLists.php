<?php

namespace App\Controller;

use Symfony\Component\HttpFoundation\Request;

trait PaginatesLists
{
    /** Returns the rows of the requested page, the page number and the number of pages. */
    private function paginate(array $rows, Request $request, int $perPage = 10): array
    {
        $pages = max(1, (int) ceil(count($rows) / $perPage));
        $page = min($pages, max(1, $request->query->getInt('page', 1)));

        return [array_slice($rows, ($page - 1) * $perPage, $perPage), $page, $pages];
    }
}
