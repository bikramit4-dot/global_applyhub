<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * FAQ page, grouped by category.
 */
final class FaqController
{
    public function index(): void
    {
        $seo = Content::seo('faq');

        View::render('public.faq.index', [
            'pageTitle' => $seo['seo_title'] ?? ('Frequently Asked Questions | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Answers about admissions, English requirements, scholarships and student visas.',
            'canonical' => url('/faq'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => Content::page('faq'),
            'groups' => Content::faqsGroupedByCategory(),
            'categories' => Content::faqCategories(),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'FAQ', 'url' => null],
            ],
        ], 'public.layout');
    }
}
