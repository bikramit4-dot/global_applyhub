<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Cached website settings (key/value table).
 */
final class Setting
{
    /** @var array<string,string>|null */
    private static ?array $cache = null;

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public static function bool(string $key, bool $default = false): bool
    {
        $value = self::get($key, null);
        if ($value === null || $value === '') {
            return $default;
        }
        return in_array(strtolower((string) $value), ['1', 'true', 'yes', 'on'], true);
    }

    /** @return array<string,string> */
    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }

        try {
            $rows = Database::select('SELECT setting_key, setting_value FROM website_settings');
        } catch (\Throwable) {
            self::$cache = [];
            return self::$cache;
        }

        $out = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        self::$cache = $out;
        return self::$cache;
    }

    /** @return array<string,array<int,array<string,mixed>>> grouped rows for the settings screen */
    public static function grouped(): array
    {
        $rows = Database::select(
            'SELECT * FROM website_settings ORDER BY setting_group, sort_order, setting_key'
        );

        $grouped = [];
        foreach ($rows as $row) {
            $grouped[(string) $row['setting_group']][] = $row;
        }
        return $grouped;
    }

    public static function set(string $key, ?string $value): void
    {
        Database::execute(
            'INSERT INTO website_settings (setting_key, setting_value) VALUES (:k, :v)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)',
            ['k' => $key, 'v' => $value]
        );
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }

    private function __construct()
    {
    }
}
