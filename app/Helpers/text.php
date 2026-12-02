<?php

declare(strict_types=1);

/**
 * Text, slug and HTML sanitising helpers.
 */

if (!function_exists('slugify')) {
    function slugify(string $text, string $fallback = 'item'): string
    {
        $text = trim(mb_strtolower($text, 'UTF-8'));
        if (function_exists('iconv')) {
            $converted = @iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
            if (is_string($converted) && $converted !== '') {
                $text = strtolower($converted);
            }
        }
        $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
        $text = trim($text, '-');
        $text = preg_replace('/-+/', '-', $text) ?? '';

        if (mb_strlen($text) > 180) {
            $text = rtrim(mb_substr($text, 0, 180), '-');
        }

        return $text === '' ? $fallback : $text;
    }
}

if (!function_exists('unique_slug')) {
    /**
     * Produce a slug that is not already used in the given table column.
     *
     * @param array<string,mixed> $params Extra bindings for the lookup query
     */
    function unique_slug(string $table, string $column, string $value, ?int $ignoreId = null): string
    {
        $base = slugify($value);
        $slug = $base;
        $i = 2;

        // Table and column names come from code, never from user input; they
        // are whitelisted here so a mistake fails loudly.
        $allowed = [
            'services' => ['slug'],
            'pages' => ['slug'],
            'universities' => ['slug'],
            'countries' => ['slug'],
            'blog_posts' => ['slug'],
            'events' => ['slug'],
            'gallery_albums' => ['slug'],
            'blog_categories' => ['slug'],
            'faq_categories' => ['slug'],
            'blog_tags' => ['slug'],
        ];

        if (!isset($allowed[$table]) || !in_array($column, $allowed[$table], true)) {
            throw new \InvalidArgumentException('Slug source table is not allowed.');
        }

        while (true) {
            $sql = "SELECT COUNT(*) FROM `{$table}` WHERE `{$column}` = :slug";
            $params = ['slug' => $slug];
            if ($ignoreId !== null) {
                $sql .= ' AND id <> :id';
                $params['id'] = $ignoreId;
            }
            if ((int) \ApplyHub\Core\Database::scalar($sql, $params) === 0) {
                return $slug;
            }
            $slug = $base . '-' . $i;
            $i++;
        }
    }
}

if (!function_exists('excerpt')) {
    function excerpt(string $html, int $limit = 160, string $fallback = ''): string
    {
        $text = trim(preg_replace('/\s+/', ' ', strip_tags($html)) ?? '');
        if ($text === '') {
            return $fallback;
        }
        if (mb_strlen($text) <= $limit) {
            return $text;
        }
        return rtrim(mb_substr($text, 0, $limit - 1)) . '…';
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $date, string $format = 'j F Y'): string
    {
        if ($date === null || $date === '' || str_starts_with($date, '0000')) {
            return '';
        }
        try {
            return (new \DateTimeImmutable($date))->format($format);
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('format_time')) {
    function format_time(?string $time): string
    {
        if ($time === null || $time === '') {
            return '';
        }
        try {
            return (new \DateTimeImmutable($time))->format('g:i A');
        } catch (\Throwable) {
            return '';
        }
    }
}

if (!function_exists('sanitize_html')) {
    /**
     * Whitelist sanitiser for rich-text content saved by administrators.
     *
     * Removes script/style/iframe (except approved video and map hosts),
     * event handler attributes, javascript: URLs and inline <script>.
     */
    function sanitize_html(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        $allowed = '<p><br><strong><b><em><i><u><s><h2><h3><h4><h5><h6><ul><ol><li><a>'
            . '<blockquote><table><thead><tbody><tr><th><td><hr><img><figure><figcaption>'
            . '<span><div><iframe>';

        // Strip disallowed tags but keep their text.
        $html = strip_tags($html, $allowed);

        // Remove event handlers and dangerous URL schemes.
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? '';

        // javascript:/data: in href/src (allow data:image for inline previews only).
        $html = preg_replace_callback(
            '/\b(href|src)\s*=\s*("([^"]*)"|\'([^\']*)\')/i',
            static function (array $m): string {
                $attr = strtolower($m[1]);
                $quote = $m[2][0] ?? '"';
                $url = trim($m[3] !== '' ? $m[3] : ($m[4] ?? ''));
                $lower = strtolower($url);

                if (str_starts_with($lower, 'javascript:') || str_starts_with($lower, 'vbscript:')) {
                    return $attr . '="#"';
                }
                if (str_starts_with($lower, 'data:') && !str_starts_with($lower, 'data:image/')) {
                    return $attr . '="#"';
                }
                return $attr . '=' . $quote . $url . $quote;
            },
            $html
        ) ?? '';

        // Only approved hosts may be embedded.
        $html = preg_replace_callback(
            '/<iframe\b[^>]*>/i',
            static function (array $m): string {
                $allowedHosts = ['www.youtube.com', 'youtube.com', 'www.youtube-nocookie.com', 'player.vimeo.com', 'www.google.com', 'maps.google.com'];
                if (!preg_match('/\bsrc\s*=\s*"([^"]+)"/i', $m[0], $src)) {
                    return '';
                }
                $host = parse_url($src[1], PHP_URL_HOST);
                if (!is_string($host) || !in_array(strtolower($host), $allowedHosts, true)) {
                    return '';
                }
                // Force a safe attribute set.
                return '<iframe src="' . e($src[1]) . '" loading="lazy" referrerpolicy="strict-origin-when-cross-origin" allowfullscreen></iframe>';
            },
            $html
        ) ?? '';

        return trim($html);
    }
}

if (!function_exists('lines_to_array')) {
    /**
     * Convert a textarea (one item per line) into a clean array.
     *
     * @return array<int,string>
     */
    function lines_to_array(?string $text): array
    {
        if ($text === null || trim($text) === '') {
            return [];
        }
        $lines = preg_split('/\r\n|\r|\n/', $text) ?: [];
        $lines = array_map('trim', $lines);
        return array_values(array_filter($lines, static fn (string $l): bool => $l !== ''));
    }
}

if (!function_exists('csv_to_array')) {
    /**
     * Convert a comma-separated field (study levels, categories) into an array.
     *
     * @return array<int,string>
     */
    function csv_to_array(?string $csv): array
    {
        if ($csv === null || trim($csv) === '') {
            return [];
        }
        $parts = array_map('trim', explode(',', $csv));
        return array_values(array_filter($parts, static fn (string $p): bool => $p !== ''));
    }
}

if (!function_exists('status_label')) {
    function status_label(string $status): string
    {
        return ucwords(str_replace('_', ' ', $status));
    }
}
