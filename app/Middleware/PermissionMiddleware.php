<?php

declare(strict_types=1);

namespace ApplyHub\Middleware;

use ApplyHub\Core\Auth;

/**
 * Requires a specific permission. Enforced server-side on the route, so
 * hiding a menu item is never the only protection.
 */
final class PermissionMiddleware
{
    public function __construct(private string $permission)
    {
    }

    public function handle(): void
    {
        Auth::requirePermission($this->permission);
    }
}
