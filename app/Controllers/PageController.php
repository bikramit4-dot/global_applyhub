<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Renders database-backed pages (About, Contact intro, etc.)
 */
final class PageController
{
    /** @param array<string,string> $params */
    public function show(array $params): void
    {
        $slug = (string) ($params['slug'] ?? '');

        $page = Content::page($slug);
        if ($page === null) {
            $this->notFound();
            return;
        }

        $view = match ((string) $page['template']) {
            'about' => 'public.about',
            default => 'public.page',
        };

        if (!is_file(BASE_PATH . 'app/Views/' . str_replace('.', '/', $view) . '.php')) {
            $view = 'public.page';
        }

        View::render($view, [
            'page' => $page,
            'sections' => Content::pageSections((int) $page['id']),
            'pageTitle' => $page['meta_title'] ?: $page['title'] . ' | ' . Setting::get('company_name'),
            'metaDescription' => (string) ($page['meta_description'] ?? ''),
            'canonical' => url('/' . $page['slug']),
            'seo' => Content::seo($slug),
        ], 'public.layout');
    }

    public function about(): void
    {
        $this->show(['slug' => 'about']);
    }

    public function notFound(): void
    {
        http_response_code(404);
        View::render('public.status', [
            'pageTitle' => 'Page not found | ' . Setting::get('company_name'),
            'statusCode' => '404',
            'heading' => 'We could not find that page',
            'message' => 'The page may have moved or the link may be incorrect. Try the menu above, or contact us and we will point you in the right direction.',
        ], 'public.layout');
    }
}
