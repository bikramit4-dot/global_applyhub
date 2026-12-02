<?php

declare(strict_types=1);

return [
    'name' => env('APP_NAME', 'Apply Hub Educational Network'),
    'env' => env('APP_ENV', 'production'),
    'debug' => filter_var(env('APP_DEBUG', false), FILTER_VALIDATE_BOOLEAN),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Kathmandu'),

    // Minutes of inactivity before an admin is signed out (0 disables).
    'idle_timeout_minutes' => (int) env('ADMIN_IDLE_TIMEOUT', 60),

    'pagination' => [
        'universities' => 9,
        'blog' => 6,
        'events' => 6,
        'gallery' => 24,
        'admin' => 20,
    ],

    'uploads' => [
        'image_max_bytes' => 5_242_880,   // 5 MB
        'document_max_bytes' => 8_388_608, // 8 MB
        'image_types' => ['jpg', 'jpeg', 'png', 'gif', 'webp'],
        'document_types' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

    'security' => [
        'login_max_attempts' => 5,
        'login_window_minutes' => 15,
        'password_min_length' => 10,
    ],
];
