<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Study destination (country) archive and detail pages.
 */
final class DestinationController
{
    public function index(): void
    {
        $seo = Content::seo('destinations');

        View::render('public.destinations.index', [
            'pageTitle' => $seo['seo_title'] ?? ('Study Destinations | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Compare education systems, costs and visa pathways across popular study destinations.',
            'canonical' => url('/destinations'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => Content::page('destinations'),
            'countries' => Content::countries(),
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $country = Content::country((string) ($params['slug'] ?? ''));
        if ($country === null) {
            (new PageController())->notFound();
            return;
        }

        $sections = [
            'Education system' => (string) ($country['education_system'] ?? ''),
            'Popular programs' => (string) ($country['popular_programs'] ?? ''),
            'Entry requirements' => (string) ($country['entry_requirements'] ?? ''),
            'English requirements' => (string) ($country['english_requirements'] ?? ''),
            'Tuition' => (string) ($country['tuition_info'] ?? ''),
            'Living costs' => (string) ($country['living_cost_info'] ?? ''),
            'Scholarships' => (string) ($country['scholarship_info'] ?? ''),
            'Visa' => (string) ($country['visa_info'] ?? ''),
            'Application process' => (string) ($country['application_process'] ?? ''),
        ];
        $sections = array_filter($sections, static fn (string $v): bool => trim($v) !== '');

        $universities = Content::universities(0, false, (int) $country['id']);
        $faqs = [];
        foreach (Content::faqs() as $faq) {
            if ((int) ($faq['country_id'] ?? 0) === (int) $country['id']) {
                $faqs[] = $faq;
            }
        }

        View::render('public.destinations.show', [
            'pageTitle' => $country['meta_title'] ?: ('Study in ' . $country['name'] . ' | ' . Setting::get('company_name')),
            'metaDescription' => (string) ($country['meta_description'] ?: $country['short_description']),
            'canonical' => url('/destinations/' . $country['slug']),
            'ogImage' => !empty($country['hero_image']) ? url((string) $country['hero_image']) : null,
            'country' => $country,
            'sections' => $sections,
            'universities' => $universities,
            'faqs' => $faqs,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Study Destinations', 'url' => '/destinations'],
                ['label' => (string) $country['name'], 'url' => null],
            ],
        ], 'public.layout');
    }
}
