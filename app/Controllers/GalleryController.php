<?php

declare(strict_types=1);

namespace ApplyHub\Controllers;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;
use ApplyHub\Models\Content;

/**
 * Photo gallery with category filter, albums and lightbox-ready markup.
 */
final class GalleryController
{
    public function index(): void
    {
        $category = trim((string) ($_GET['category'] ?? ''));
        $seo = Content::seo('gallery');

        View::render('public.gallery.index', [
            'pageTitle' => $seo['seo_title'] ?? ('Gallery | ' . Setting::get('company_name')),
            'metaDescription' => $seo['meta_description'] ?? 'Photos from student activities, university events, seminars and workshops.',
            'canonical' => url('/gallery'),
            'robots' => $seo['robots'] ?? 'index,follow',
            'page' => Content::page('gallery'),
            'images' => Content::galleryImages($category),
            'categories' => Content::galleryCategories(),
            'albums' => Content::albums(),
            'activeCategory' => $category,
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Gallery', 'url' => null],
            ],
        ], 'public.layout');
    }

    /** @param array<string,string> $params */
    public function album(array $params): void
    {
        $album = Content::album((string) ($params['slug'] ?? ''));
        if ($album === null) {
            (new PageController())->notFound();
            return;
        }

        View::render('public.gallery.album', [
            'pageTitle' => $album['title'] . ' | Gallery | ' . Setting::get('company_name'),
            'metaDescription' => (string) ($album['description'] ?? ''),
            'canonical' => url('/gallery/' . $album['slug']),
            'album' => $album,
            'images' => Content::albumImages((int) $album['id']),
            'breadcrumbs' => [
                ['label' => 'Home', 'url' => '/'],
                ['label' => 'Gallery', 'url' => '/gallery'],
                ['label' => (string) $album['title'], 'url' => null],
            ],
        ], 'public.layout');
    }
}
