<?php

declare(strict_types=1);

use ApplyHub\Controllers\Admin\ActivityController;
use ApplyHub\Controllers\Admin\ApplicationController;
use ApplyHub\Controllers\Admin\AuthController;
use ApplyHub\Controllers\Admin\DashboardController;
use ApplyHub\Controllers\Admin\HomepageController;
use ApplyHub\Controllers\Admin\InquiryController;
use ApplyHub\Controllers\Admin\MediaController;
use ApplyHub\Controllers\Admin\NavigationController;
use ApplyHub\Controllers\Admin\ResourceController;
use ApplyHub\Controllers\Admin\SettingsController;
use ApplyHub\Core\Router;
use ApplyHub\Middleware\AuthMiddleware;
use ApplyHub\Middleware\PermissionMiddleware;

/**
 * Admin panel routes.
 *
 * @param Router $router
 */
return static function (Router $router): void {
    $auth = static fn (string $permission): array => [
        new AuthMiddleware(),
        new PermissionMiddleware($permission),
    ];

    /* Guest ------------------------------------------------------------- */
    $router->get('/admin/login', [AuthController::class, 'showLogin']);
    $router->post('/admin/login', [AuthController::class, 'login']);

    /* Dashboard and account --------------------------------------------- */
    $router->get('/admin', [DashboardController::class, 'index'], $auth('dashboard.view'));
    $router->get('/admin/change-password', [AuthController::class, 'showChangePassword'], [new AuthMiddleware()]);
    $router->post('/admin/change-password', [AuthController::class, 'changePassword'], [new AuthMiddleware()]);
    $router->post('/admin/logout', [AuthController::class, 'logout'], [new AuthMiddleware()]);

    /* Homepage builder --------------------------------------------------- */
    $router->get('/admin/homepage', [HomepageController::class, 'index'], $auth('content.edit'));
    $router->get('/admin/homepage/{id}/edit', [HomepageController::class, 'edit'], $auth('content.edit'));
    $router->post('/admin/homepage/{id}', [HomepageController::class, 'update'], $auth('content.edit'));

    /* Media library ------------------------------------------------------ */
    $router->get('/admin/media', [MediaController::class, 'index'], $auth('media.view'));
    $router->post('/admin/media', [MediaController::class, 'upload'], $auth('media.create'));
    $router->post('/admin/media/{id}/delete', [MediaController::class, 'delete'], $auth('media.delete'));

    /* Applications ------------------------------------------------------- */
    $router->get('/admin/applications', [ApplicationController::class, 'index'], $auth('applications.view'));
    $router->get('/admin/applications/export', [ApplicationController::class, 'export'], $auth('applications.export'));
    $router->get('/admin/applications/documents/{id}/download', [ApplicationController::class, 'download'], $auth('applications.view'));
    $router->get('/admin/applications/{id}', [ApplicationController::class, 'show'], $auth('applications.view'));
    $router->post('/admin/applications/{id}', [ApplicationController::class, 'update'], $auth('applications.edit'));

    /* Inquiries ---------------------------------------------------------- */
    $router->get('/admin/inquiries', [InquiryController::class, 'index'], $auth('inquiries.view'));
    $router->get('/admin/inquiries/export', [InquiryController::class, 'export'], $auth('inquiries.export'));
    $router->get('/admin/inquiries/{id}', [InquiryController::class, 'show'], $auth('inquiries.view'));
    $router->post('/admin/inquiries/{id}', [InquiryController::class, 'update'], $auth('inquiries.edit'));

    /* Settings, navigation, logs ----------------------------------------- */
    $router->get('/admin/settings', [SettingsController::class, 'index'], $auth('settings.manage'));
    $router->post('/admin/settings', [SettingsController::class, 'update'], $auth('settings.manage'));
    $router->post('/admin/settings/test-mail', [SettingsController::class, 'testMail'], $auth('settings.manage'));

    $router->get('/admin/navigation', [NavigationController::class, 'index'], $auth('settings.manage'));
    $router->post('/admin/navigation', [NavigationController::class, 'save'], $auth('settings.manage'));

    $router->get('/admin/activity', [ActivityController::class, 'index'], $auth('logs.view'));

    /* Generic content resources ------------------------------------------ */
    $resources = require BASE_PATH . 'config/admin/resources.php';
    foreach ($resources as $slug => $resource) {
        $permission = (string) ($resource['permission'] ?? 'content.edit');

        $router->get('/admin/' . $slug, static function () use ($slug): void {
            (new ResourceController($slug))->index();
        }, $auth($permission));

        $router->get('/admin/' . $slug . '/create', static function () use ($slug): void {
            (new ResourceController($slug))->create();
        }, $auth($permission));

        $router->post('/admin/' . $slug, static function () use ($slug): void {
            (new ResourceController($slug))->store();
        }, $auth($permission));

        $router->get('/admin/' . $slug . '/{id}/edit', static function (array $params) use ($slug): void {
            (new ResourceController($slug))->edit($params);
        }, $auth($permission));

        $router->post('/admin/' . $slug . '/{id}', static function (array $params) use ($slug): void {
            (new ResourceController($slug))->update($params);
        }, $auth($permission));

        $router->post('/admin/' . $slug . '/{id}/delete', static function (array $params) use ($slug): void {
            (new ResourceController($slug))->destroy($params);
        }, $auth($permission));
    }
};
