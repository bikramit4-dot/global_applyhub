<?php

declare(strict_types=1);

/**
 * Security and output helpers.
 */

if (!function_exists('e')) {
    /**
     * Escape a value for HTML output. Every dynamic value in a template goes
     * through this function.
     */
    function e(mixed $value): string
    {
        if ($value === null || $value === false) {
            return '';
        }
        if (is_bool($value)) {
            return $value ? '1' : '';
        }
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('client_ip')) {
    function client_ip(): string
    {
        // REMOTE_ADDR only: forwarded headers can be spoofed and are not
        // trusted here unless a reverse proxy is explicitly configured.
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \ApplyHub\Core\Csrf::token();
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return '<input type="hidden" name="_token" value="' . e(\ApplyHub\Core\Csrf::token()) . '">';
    }
}

if (!function_exists('honeypot_field')) {
    /**
     * Spam trap: a field real users never see or fill in.
     */
    function honeypot_field(): string
    {
        return '<div style="position:absolute;left:-9999px;top:auto;width:1px;height:1px;overflow:hidden" aria-hidden="true">'
            . '<label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off" value=""></label>'
            . '</div>';
    }
}

if (!function_exists('mask_email')) {
    function mask_email(string $email): string
    {
        $parts = explode('@', $email, 2);
        if (count($parts) !== 2) {
            return '***';
        }
        $name = $parts[0];
        $visible = mb_substr($name, 0, 1);
        return $visible . str_repeat('*', max(2, mb_strlen($name) - 1)) . '@' . $parts[1];
    }
}
