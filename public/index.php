<?php

declare(strict_types=1);

/**
 * Apply Hub Educational Network - public front controller.
 */

require dirname(__DIR__) . '/app/Core/bootstrap.php';

use ApplyHub\Controllers\PageController;
use ApplyHub\Core\Router;
use ApplyHub\Middleware\CsrfMiddleware;

/* Security headers (the .htaccess repeats these for static files) */
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.jsdelivr.net; "
    . "font-src 'self' https://fonts.gstatic.com data:; "
    . "img-src 'self' data: https:; "
    . "media-src 'self'; "
    . "frame-src 'self' https://www.youtube.com https://www.youtube-nocookie.com https://player.vimeo.com https://www.google.com https://maps.google.com; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
);

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

/* Reject POST requests without a CSRF token */
(new CsrfMiddleware())->handle();

$router = new Router();
(require BASE_PATH . 'routes/web.php')($router);

$router->fallback(static function (): void {
    (new PageController())->notFound();
});

$router->dispatch();
