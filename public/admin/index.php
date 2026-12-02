<?php

declare(strict_types=1);

/**
 * Apply Hub Educational Network - admin front controller.
 */

require dirname(__DIR__, 2) . '/app/Core/bootstrap.php';

use ApplyHub\Controllers\PageController;
use ApplyHub\Core\Router;
use ApplyHub\Middleware\CsrfMiddleware;

header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: SAMEORIGIN');
header('Referrer-Policy: same-origin');
header(
    "Content-Security-Policy: default-src 'self'; "
    . "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net; "
    . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
    . "img-src 'self' data:; "
    . "font-src 'self' https://fonts.gstatic.com data:; "
    . "frame-src 'self' https://www.google.com; "
    . "object-src 'none'; base-uri 'self'; form-action 'self'; frame-ancestors 'self'"
);

// The admin panel must never be cached by browsers or proxies.
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
    header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
}

(new CsrfMiddleware())->handle();

$router = new Router();
(require BASE_PATH . 'routes/admin.php')($router);

$router->fallback(static function (): void {
    http_response_code(404);
    \ApplyHub\Core\View::render('admin.not-found', [
        'pageTitle' => 'Not found',
        'admin' => \ApplyHub\Core\Auth::user(),
    ], 'admin.layout');
});

$router->dispatch();
