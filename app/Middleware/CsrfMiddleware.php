<?php

declare(strict_types=1);

namespace ApplyHub\Middleware;

use ApplyHub\Core\Csrf;

/**
 * Rejects POST requests without a valid CSRF token.
 */
final class CsrfMiddleware
{
    public function handle(): void
    {
        if (strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET')) !== 'POST') {
            return;
        }

        if (Csrf::check()) {
            return;
        }

        http_response_code(419);
        $_SESSION['_errors'] = ['_token' => 'Your session expired. Please submit the form again.'];

        \ApplyHub\Core\View::render('public.status', [
            'pageTitle' => 'Session expired',
            'statusCode' => '419',
            'heading' => 'Your session expired',
            'message' => 'This form was open for too long, or cookies are blocked in your browser. Please go back and submit it again.',
        ], 'public.layout');
        exit;
    }
}
