<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * University directory with country, level and category filters.
 */
final class UniversityController
{
    public function index(): void
    {
        $countrySlug = trim((string) ($_GET['country'] ?? ''));
        $level = trim((string) ($_GET['level'] ?? ''));
        $category = trim((string) ($_GET['category'] ?? ''));
        $search = trim((string) ($_GET['q'] ?? ''));

        $country = $countrySlug !== '' ? Content::country($countrySlug) : null;
        $countryId = $country !== null ? (int) $country['id'] : 0;

        $perPage = (int) config('app.pagination.universities', 9);
        $total = Content::countUniversities($countryId, $level, $category, $search);
        $meta = paginate($total, $perPage);

        $seo = Content::seo('universities');

        View::render('public.universities.index', [
            'pageTitle' => $seo['seo_title'] ?? ('University Directory | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Browse universities abroad by country, study level and subject area.',
            'canonical' => url('/universities'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => Content::page('universities'),
            'universities' => Content::universitiesPaginated($perPage, $meta['offset'], $countryId, $level, $category, $search),
            'countries' => Content::countries(),
            'levels' => Content::universityLevels(),
            'categories' => Content::universityCategories(),
            'meta' => $meta,
            'filters' => [
                'country' => $countrySlug,
                'level' => $level,
                'category' => $category,
                'q' => $search,
            ],
            'activeCountry' => $country,
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $university = Content::university((string) ($params['slug'] ?? ''));
        if ($university === null) {
            (new PageController())->notFound();
            return;
        }

        View::render('public.universities.show', [
            'pageTitle' => $university['meta_title'] ?: ($university['name'] . ' | ' . Setting::get('company_name')),
            'metaDescription' => (string) ($university['meta_description'] ?: excerpt((string) ($university['description'] ?? ''), 200)),
            'canonical' => url('/universities/' . $university['slug']),
            'ogImage' => !empty($university['cover_image']) ? url((string) $university['cover_image']) : null,
            'robots' => (int) $university['is_verified'] === 1 ? 'index,follow' : 'noindex,follow',
            'university' => $university,
            'programs' => Content::universityPrograms((int) $university['id']),
            'levels' => csv_to_array((string) ($university['study_levels'] ?? '')),
            'categories' => csv_to_array((string) ($university['course_categories'] ?? '')),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Universities', 'url' => '/universities'],
                ['label' => (string) $university['name'], 'url' => null],
            ],
        ], 'public.layout');
    }
}
