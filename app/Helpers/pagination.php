<?php

declare(strict_types=1);

/**
 * Pagination helpers.
 */

if (!function_exists('paginate')) {
    /**
     * Work out the paging window and LIMIT/OFFSET for a query.
     *
     * @return array{page:int,perPage:int,offset:int,total:int,lastPage:int,from:int,to:int}
     */
    function paginate(int $total, int $perPage = 12, ?int $page = null): array
    {
        $perPage = max(1, $perPage);
        $total = max(0, $total);
        $lastPage = max(1, (int) ceil($total / $perPage));

        $page = $page ?? (int) ($_GET['page'] ?? 1);
        $page = max(1, min($page, $lastPage));

        $offset = ($page - 1) * $perPage;
        $from = $total === 0 ? 0 : $offset + 1;
        $to = min($total, $offset + $perPage);

        return [
            'page' => $page,
            'perPage' => $perPage,
            'offset' => $offset,
            'total' => $total,
            'lastPage' => $lastPage,
            'from' => $from,
            'to' => $to,
        ];
    }
}

if (!function_exists('pagination_links')) {
    /**
     * Render pagination markup. Returns '' when there is a single page.
     *
     * @param array{page:int,lastPage:int,total:int} $meta
     */
    function pagination_links(array $meta, ?string $path = null): string
    {
        if (($meta['lastPage'] ?? 1) <= 1) {
            return '';
        }

        $page = (int) $meta['page'];
        $last = (int) $meta['lastPage'];
        $path = $path ?? request_path();

        $window = 2;
        $start = max(1, $page - $window);
        $end = min($last, $page + $window);

        $html = '<nav class="pagination" aria-label="Pagination"><ul>';

        if ($page > 1) {
            $html .= '<li><a class="page-link" href="' . e(query_url(['page' => $page - 1], $path)) . '" rel="prev" aria-label="Previous page">&laquo;</a></li>';
        }

        if ($start > 1) {
            $html .= '<li><a class="page-link" href="' . e(query_url(['page' => 1], $path)) . '">1</a></li>';
            if ($start > 2) {
                $html .= '<li class="page-gap" aria-hidden="true">…</li>';
            }
        }

        for ($i = $start; $i <= $end; $i++) {
            $active = $i === $page;
            $html .= '<li>' . ($active
                ? '<span class="page-link is-current" aria-current="page">' . $i . '</span>'
                : '<a class="page-link" href="' . e(query_url(['page' => $i], $path)) . '">' . $i . '</a>')
                . '</li>';
        }

        if ($end < $last) {
            if ($end < $last - 1) {
                $html .= '<li class="page-gap" aria-hidden="true">…</li>';
            }
            $html .= '<li><a class="page-link" href="' . e(query_url(['page' => $last], $path)) . '">' . $last . '</a></li>';
        }

        if ($page < $last) {
            $html .= '<li><a class="page-link" href="' . e(query_url(['page' => $page + 1], $path)) . '" rel="next" aria-label="Next page">&raquo;</a></li>';
        }

        return $html . '</ul></nav>';
    }
}
