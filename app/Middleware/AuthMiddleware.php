<?php

declare(strict_types=1);

namespace ApplyHub\Middleware;

use ApplyHub\Core\Auth;

/**
 * Requires a signed-in administrator.
 */
final class AuthMiddleware
{
    public function handle(): void
    {
        Auth::requireLogin();

        // Force a password change while the seeded password is still in use.
        $user = Auth::user();
        if ($user !== null && (int) ($user['must_change_password'] ?? 0) === 1) {
            if (!str_starts_with(request_path(), '/admin/change-password')
                && !str_starts_with(request_path(), '/admin/logout')) {
                flash('error', 'Please choose a new password before continuing.');
                redirect('/admin/change-password');
            }
        }
    }
}
