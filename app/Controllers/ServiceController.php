<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Services archive and detail pages.
 */
final class ServiceController
{
    public function index(): void
    {
        $search = trim((string) ($_GET['q'] ?? ''));
        $perPage = (int) config('app.pagination.universities', 9);
        $total = Content::countServices($search);
        $meta = paginate($total, $perPage);

        $seo = Content::seo('services');

        View::render('public.services.index', [
            'pageTitle' => $seo['seo_title'] ?? ('Study Abroad Services | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Counselling, university selection, application assistance, scholarships, English tests, visa and pre-departure guidance.',
            'canonical' => url('/services'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => Content::page('services'),
            'services' => Content::servicesPaginated($perPage, $meta['offset'], $search),
            'meta' => $meta,
            'search' => $search,
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $service = Content::service((string) ($params['slug'] ?? ''));
        if ($service === null) {
            (new PageController())->notFound();
            return;
        }

        $related = array_values(array_filter(
            Content::services(0),
            static fn (array $item): bool => (int) $item['id'] !== (int) $service['id']
        ));

        View::render('public.services.show', [
            'pageTitle' => $service['meta_title'] ?: $service['title'] . ' | ' . Setting::get('company_name'),
            'metaDescription' => (string) ($service['meta_description'] ?: $service['short_description']),
            'canonical' => url('/services/' . $service['slug']),
            'service' => $service,
            'benefits' => lines_to_array((string) ($service['benefits'] ?? '')),
            'related' => array_slice($related, 0, 3),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Services', 'url' => '/services'],
                ['label' => (string) $service['title'], 'url' => null],
            ],
        ], 'public.layout');
    }
}
