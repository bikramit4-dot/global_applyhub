<?php

declare(strict_types=1);

/**
 * Router for PHP's built-in development server only.
 *
 *   php -S 127.0.0.1:8000 -t public dev-server.php
 *
 * It mirrors the .htaccess rules: real files are served directly, /admin is
 * handled by the admin front controller and everything else by the public one.
 *
 * Not used in production. Apache/Nginx handle routing there.
 */

$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$file = __DIR__ . '/public' . $path;

// Serve real files (CSS, JS, images, uploads) as PHP's server would.
if ($path !== '/' && is_file($file)) {
    return false;
}

if (str_starts_with($path, '/admin')) {
    require __DIR__ . '/public/admin/index.php';
    return true;
}

require __DIR__ . '/public/index.php';
return true;
