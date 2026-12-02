<?php

declare(strict_types=1);

/**
 * Config access.
 *
 *   config('app.name')
 *   config('database.connections.mysql.host')
 */

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        static $cache = [];

        [$file, $path] = array_pad(explode('.', $key, 2), 2, null);

        if (!array_key_exists($file, $cache)) {
            $configFile = BASE_PATH . 'config/' . $file . '.php';
            $cache[$file] = is_file($configFile) ? require $configFile : [];
        }

        if ($path === null) {
            return $cache[$file];
        }

        $value = $cache[$file];
        foreach (explode('.', $path) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
