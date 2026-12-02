<?php

declare(strict_types=1);

namespace ApplyHub\Middleware;

use ApplyHub\Core\Setting;
use ApplyHub\Core\View;

/**
 * Serves a maintenance page to the public when maintenance mode is on.
 * Admin routes are never affected.
 */
final class MaintenanceMiddleware
{
    public function handle(): void
    {
        if (!Setting::bool('maintenance_mode')) {
            return;
        }

        if (str_starts_with(request_path(), '/admin')) {
            return;
        }

        http_response_code(503);
        header('Retry-After: 3600');

        View::render('public.status', [
            'pageTitle' => 'We will be back shortly',
            'statusCode' => '503',
            'heading' => 'We are doing some maintenance',
            'message' => 'Our website is temporarily unavailable while we make improvements. Please check back soon, or contact us by phone or email.',
        ], 'public.layout');

        exit;
    }
}
