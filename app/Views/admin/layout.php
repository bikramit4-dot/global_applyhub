<?php

declare(strict_types=1);

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Setting;

$admin = $admin ?? Auth::user();
$company = (string) Setting::get('company_name', 'Apply Hub Educational Network');
$menu = require BASE_PATH . 'config/admin/menu.php';
$current = request_path();
$pageTitle = $pageTitle ?? 'Admin';
$flashes = flash_messages();
$unreadInquiryCount = Auth::can('inquiries.view')
    ? (int) Database::scalar('SELECT COUNT(*) FROM inquiries WHERE is_read = 0')
    : 0;

$adminName = (string) ($admin['name'] ?? 'Administrator');
$adminRole = (string) ($admin['role_name'] ?? '');
$initials = '';
foreach (preg_split('/\s+/', trim($adminName)) ?: [] as $part) {
    if ($part !== '') {
        $initials .= mb_strtoupper(mb_substr($part, 0, 1));
    }
    if (mb_strlen($initials) >= 2) {
        break;
    }
}
$initials = $initials !== '' ? $initials : 'A';

$isActive = static function (string $url) use ($current): bool {
    if ($url === '/admin') {
        return $current === '/admin' || $current === '/admin/';
    }
    return str_starts_with($current, $url);
};
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title><?= e($pageTitle) ?> · Admin · <?= e($company) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/admin/css/admin.css')) ?>?v=<?= e((string) filemtime(PUBLIC_PATH . 'admin/css/admin.css')) ?>">
</head>
<body class="admin">
<a class="skip-link" href="#admin-main">Skip to content</a>

<div class="admin-shell">
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <span class="brand-mark" aria-hidden="true">AH</span>
            <span class="sidebar-brand-text">
                <strong>Apply Hub</strong>
                <small>Admin panel</small>
            </span>
        </div>

        <nav class="sidebar-nav" aria-label="Admin navigation">
            <?php foreach ($menu as $group): ?>
                <?php
                $visible = array_values(array_filter($group['items'], static function (array $item): bool {
                    return ($item['enabled'] ?? false) === true
                        && ($item['permission'] === null || Auth::can((string) $item['permission']));
                }));
                if ($visible === []) {
                    continue;
                }
                ?>
                <div class="nav-group">
                    <?php if ($group['heading'] !== null): ?>
                        <p class="nav-group-title"><?= e((string) $group['heading']) ?></p>
                    <?php endif; ?>
                    <ul>
                        <?php foreach ($visible as $item): ?>
                            <li>
                                <a class="sidebar-link<?= $isActive((string) $item['url']) ? ' is-active' : '' ?>"
                                   href="<?= e(url((string) $item['url'])) ?>">
                                    <?= icon((string) $item['icon'], 'icon', 18) ?>
                                    <span><?= e((string) $item['label']) ?></span>
                                </a>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <a class="sidebar-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">
                <?= icon('eye', 'icon', 18) ?><span>View website</span>
            </a>
            <p class="sidebar-version">Apply Hub CMS v1.0</p>
        </div>
    </aside>

    <div class="admin-main">
        <header class="topbar">
            <button class="sidebar-toggle" id="sidebar-toggle" aria-expanded="false" aria-controls="sidebar" aria-label="Toggle menu">
                <?= icon('menu', 'icon', 22) ?>
            </button>

            <h1 class="topbar-title"><?= e($pageTitle) ?></h1>

            <div class="topbar-actions">
                <?php if (Auth::can('inquiries.view')): ?>
                    <a class="notification-link" href="<?= e(url('/admin/inquiries')) ?>" aria-label="Inquiries<?= $unreadInquiryCount > 0 ? ', ' . $unreadInquiryCount . ' unread' : '' ?>" title="Inquiries">
                        <?= icon('bell', 'icon', 20) ?>
                        <?php if ($unreadInquiryCount > 0): ?>
                            <span class="notification-count" aria-hidden="true"><?= e((string) min($unreadInquiryCount, 99)) ?><?= $unreadInquiryCount > 99 ? '+' : '' ?></span>
                        <?php endif; ?>
                    </a>
                <?php endif; ?>
                <a class="btn btn-sm btn-outline topbar-site-link" href="<?= e(url('/')) ?>" target="_blank" rel="noopener">View site</a>

                <details class="user-menu">
                    <summary aria-label="Account menu">
                        <span class="avatar"><?= e($initials) ?></span>
                        <span class="user-meta">
                            <strong><?= e($adminName) ?></strong>
                            <?php if ($adminRole !== ''): ?><small><?= e($adminRole) ?></small><?php endif; ?>
                        </span>
                        <?= icon('chevron-down', 'icon', 16) ?>
                    </summary>
                    <div class="user-menu-panel">
                        <a href="<?= e(url('/admin/change-password')) ?>">Change password</a>
                        <form method="post" action="<?= e(url('/admin/logout')) ?>">
                            <?= csrf_field() ?>
                            <button type="submit">Sign out</button>
                        </form>
                    </div>
                </details>
            </div>
        </header>

        <main class="admin-content" id="admin-main">
            <?php foreach ($flashes as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?>" role="status">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>
    </div>
</div>

<div class="sidebar-scrim" id="sidebar-scrim" hidden></div>
<script src="<?= e(asset('/admin/js/admin.js')) ?>" defer></script>
</body>
</html>
