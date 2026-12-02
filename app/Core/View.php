<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Plain-PHP view renderer with layout support.
 */
final class View
{
    /**
     * @param array<string,mixed> $data
     */
    public static function render(string $template, array $data = [], ?string $layout = null): void
    {
        $content = self::capture($template, $data);

        if ($layout === null) {
            echo self::applyBasePath($content);
            return;
        }

        $data['content'] = $content;
        echo self::applyBasePath(self::capture($layout, $data));
    }

    /**
     * Prefix root-absolute links in the rendered page with the subfolder the
     * site is served from. A no-op when the document root points at public/.
     */
    private static function applyBasePath(string $html): string
    {
        $base = app_base_path();
        if ($base === '') {
            return $html;
        }

        $html = preg_replace_callback(
            '#(\b(?:href|src|action)\s*=\s*")(/[^"]*)"#i',
            static function (array $m) use ($base): string {
                $url = $m[2];
                if (str_starts_with($url, '//') || $url === $base || str_starts_with($url, $base . '/')) {
                    return $m[1] . $url . '"';
                }
                return $m[1] . $base . $url . '"';
            },
            $html
        ) ?? $html;

        $html = preg_replace_callback(
            '#url\(\s*([\'"]?)(/[^)]*)\)#i',
            static function (array $m) use ($base): string {
                $url = $m[2];
                if (str_starts_with($url, '//') || str_starts_with($url, $base . '/')) {
                    return 'url(' . $m[1] . $url . ')';
                }
                return 'url(' . $m[1] . $base . $url . ')';
            },
            $html
        ) ?? $html;

        return $html;
    }

    /**
     * @param array<string,mixed> $data
     */
    public static function capture(string $template, array $data = []): string
    {
        $file = BASE_PATH . 'app/Views/' . str_replace('.', '/', $template) . '.php';
        if (!is_file($file)) {
            throw new \RuntimeException('View not found: ' . $template);
        }

        $level = ob_get_level();
        ob_start();
        try {
            extract($data, EXTR_SKIP);
            require $file;
            return (string) ob_get_clean();
        } catch (\Throwable $e) {
            while (ob_get_level() > $level) {
                ob_end_clean();
            }
            throw $e;
        }
    }
}
