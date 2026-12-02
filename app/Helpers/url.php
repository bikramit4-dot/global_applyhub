<?php

declare(strict_types=1);

/**
 * URL helpers.
 *
 * Templates always link with root-absolute paths ("/about", "/admin/login").
 * When the site lives in a subfolder, every link is prefixed with that
 * subfolder so nothing breaks.
 */

if (!function_exists('app_base_path')) {
    /**
     * The subfolder the application is served from, or '' at the domain root.
     */
    function app_base_path(): string
    {
        static $cache = null;
        if ($cache !== null) {
            return $cache;
        }

        $configured = trim((string) env('APP_BASE_PATH', ''));
        if ($configured !== '' && $configured !== '/') {
            return $cache = '/' . trim($configured, '/');
        }

        $urlPath = parse_url((string) env('APP_URL', ''), PHP_URL_PATH);
        $cache = is_string($urlPath) && $urlPath !== '/' ? rtrim($urlPath, '/') : '';

        return $cache;
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        if (preg_match('#^(https?:)?//#i', $path) || str_starts_with($path, 'mailto:') || str_starts_with($path, 'tel:')) {
            return $path;
        }

        $base = app_base_path();

        if ($path === '') {
            return $base === '' ? '/' : $base . '/';
        }

        if (!str_starts_with($path, '/')) {
            $path = '/' . $path;
        }

        return $base . $path;
    }
}

if (!function_exists('absolute_url')) {
    /**
     * Build a fully qualified URL from a root-relative path.
     *
     * Needed for canonical tags, Open Graph images, sitemaps and robots.txt,
     * which search engines require to be absolute.
     */
    function absolute_url(string $path = ''): string
    {
        if (preg_match('#^https?://#i', $path)) {
            return $path;
        }

        $configured = trim((string) env('APP_URL', ''));
        $parts = $configured !== '' ? parse_url($configured) : false;

        if (is_array($parts) && !empty($parts['host'])) {
            $origin = ($parts['scheme'] ?? 'http') . '://' . $parts['host'];
            if (!empty($parts['port'])) {
                $origin .= ':' . $parts['port'];
            }
            return $origin . url($path);
        }

        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host . url($path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return url($path);
    }
}

if (!function_exists('redirect')) {
    function redirect(string $path, int $status = 302): never
    {
        $location = preg_match('#^https?://#i', $path) ? $path : url($path);
        header('Location: ' . $location, true, $status);
        exit;
    }
}

if (!function_exists('back')) {
    function back(string $fallback = '/'): never
    {
        $referer = $_SERVER['HTTP_REFERER'] ?? '';
        if ($referer !== '' && str_contains($referer, (string) ($_SERVER['HTTP_HOST'] ?? ''))) {
            header('Location: ' . $referer, true, 302);
            exit;
        }
        redirect($fallback);
    }
}

if (!function_exists('request_path')) {
    /**
     * The current request path with the subfolder removed, e.g. "/blog/my-post".
     */
    function request_path(): string
    {
        $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($uri, PHP_URL_PATH);
        $path = is_string($path) && $path !== '' ? $path : '/';

        $base = app_base_path();
        if ($base !== '' && str_starts_with($path, $base)) {
            $path = substr($path, strlen($base));
            if ($path === '' || $path === false) {
                $path = '/';
            }
        }

        $path = '/' . trim($path, '/');

        return $path === '/' ? '/' : rtrim($path, '/');
    }
}

if (!function_exists('current_url')) {
    function current_url(): string
    {
        $scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $host = (string) ($_SERVER['HTTP_HOST'] ?? 'localhost');
        return $scheme . '://' . $host . (string) ($_SERVER['REQUEST_URI'] ?? '/');
    }
}

if (!function_exists('query_url')) {
    /**
     * Current path with merged query parameters (used by filters and pagination).
     *
     * @param array<string,mixed> $params
     */
    function query_url(array $params, ?string $path = null): string
    {
        $path = $path ?? request_path();
        $query = $_GET;
        foreach ($params as $key => $value) {
            if ($value === null || $value === '') {
                unset($query[$key]);
            } else {
                $query[$key] = $value;
            }
        }
        $query = array_filter($query, static fn ($v) => $v !== '' && $v !== null);
        return url($path) . ($query === [] ? '' : '?' . http_build_query($query));
    }
}
