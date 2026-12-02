<?php

declare(strict_types=1);

/**
 * Flash messages and old form input.
 */

if (!function_exists('flash')) {
    function flash(string $type, string $message): void
    {
        $_SESSION['_flash'][] = ['type' => $type, 'message' => $message];
    }
}

if (!function_exists('flash_messages')) {
    /**
     * @return array<int,array{type:string,message:string}>
     */
    function flash_messages(): array
    {
        $messages = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return is_array($messages) ? $messages : [];
    }
}

if (!function_exists('has_flash')) {
    function has_flash(): bool
    {
        return !empty($_SESSION['_flash']);
    }
}

if (!function_exists('set_old')) {
    /**
     * @param array<string,mixed> $input
     */
    function set_old(array $input): void
    {
        unset($input['_token'], $input['password'], $input['password_confirmation'], $input['smtp_password']);
        $_SESSION['_old'] = $input;
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('clear_old')) {
    function clear_old(): void
    {
        unset($_SESSION['_old']);
    }
}

if (!function_exists('form_errors')) {
    /**
     * @return array<string,string>
     */
    function form_errors(): array
    {
        $errors = $_SESSION['_errors'] ?? [];
        unset($_SESSION['_errors']);
        return is_array($errors) ? $errors : [];
    }
}

if (!function_exists('set_errors')) {
    /**
     * @param array<string,string> $errors
     */
    function set_errors(array $errors): void
    {
        $_SESSION['_errors'] = $errors;
    }
}
