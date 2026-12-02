<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Public home page.
 */
final class HomeController
{
    public function index(): void
    {
        $sections = [];
        foreach (Content::homepageSections() as $section) {
            $sections[(string) $section['section_key']] = $section;
        }

        $limit = static fn (string $key, int $fallback): int => (int) ($sections[$key]['item_limit'] ?? $fallback) ?: $fallback;

        View::render('public.home', [
            'pageTitle' => Setting::get('site_seo_title', Setting::get('company_name')),
            'metaDescription' => (string) Setting::get('site_seo_description', ''),
            'canonical' => url('/'),
            'sections' => $sections,
            'features' => Content::features($limit('why_us', 6)),
            'services' => Content::services($limit('services', 6)),
            'countries' => Content::countries($limit('destinations', 6), true),
            'universities' => Content::universities($limit('universities', 6), true),
            'testimonials' => Content::testimonials($limit('testimonials', 6)),
            'posts' => Content::posts($limit('latest', 3)),
            'events' => Content::events(2, true),
        ], 'public.layout');
    }
}
