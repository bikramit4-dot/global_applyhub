<?php

declare(strict_types=1);

use ApplyHub\Controllers\ApplyController;
use ApplyHub\Controllers\BlogController;
use ApplyHub\Controllers\ContactController;
use ApplyHub\Controllers\DestinationController;
use ApplyHub\Controllers\FaqController;
use ApplyHub\Controllers\GalleryController;
use ApplyHub\Controllers\HomeController;
use ApplyHub\Controllers\PageController;
use ApplyHub\Controllers\ServiceController;
use ApplyHub\Controllers\SitemapController;
use ApplyHub\Controllers\UniversityController;
use ApplyHub\Core\Router;
use ApplyHub\Middleware\MaintenanceMiddleware;

/**
 * Public website routes.
 *
 * @param Router $router
 */
return static function (Router $router): void {
    $mw = [new MaintenanceMiddleware()];

    $router->get('/', [HomeController::class, 'index'], $mw);
    $router->get('/about', [PageController::class, 'about'], $mw);

    // Services
    $router->get('/services', [ServiceController::class, 'index'], $mw);
    $router->get('/services/{slug}', [ServiceController::class, 'show'], $mw);

    // Study destinations
    $router->get('/destinations', [DestinationController::class, 'index'], $mw);
    $router->get('/destinations/{slug}', [DestinationController::class, 'show'], $mw);

    // University directory
    $router->get('/universities', [UniversityController::class, 'index'], $mw);
    $router->get('/universities/{slug}', [UniversityController::class, 'show'], $mw);

    // Blog and events
    $router->get('/blog', [BlogController::class, 'index'], $mw);
    $router->get('/blog/{slug}', [BlogController::class, 'post'], $mw);
    $router->get('/events', [BlogController::class, 'events'], $mw);
    $router->get('/events/{slug}', [BlogController::class, 'event'], $mw);
    $router->post('/events/{slug}/register', [BlogController::class, 'register'], $mw);

    // FAQ, gallery
    $router->get('/faq', [FaqController::class, 'index'], $mw);
    $router->get('/gallery', [GalleryController::class, 'index'], $mw);
    $router->get('/gallery/{slug}', [GalleryController::class, 'album'], $mw);

    // Contact and applications
    $router->get('/contact', [ContactController::class, 'show'], $mw);
    $router->post('/contact', [ContactController::class, 'submit'], $mw);
    $router->get('/apply', [ApplyController::class, 'show'], $mw);
    $router->post('/apply', [ApplyController::class, 'submit'], $mw);

    // Search engine files
    $router->get('/sitemap.xml', [SitemapController::class, 'xml']);
    $router->get('/robots.txt', [SitemapController::class, 'robots']);

    // Generic CMS page: /p/{slug}
    $router->get('/p/{slug}', [PageController::class, 'show'], $mw);
};
