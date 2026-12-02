<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;

$company = (string) Setting::get('company_name', 'Apply Hub Educational Network');
$emailValue = (string) old('email', '');
$error = $errors['email'] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Sign in · <?= e($company) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Rajdhani:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('/admin/css/admin.css')) ?>?v=<?= e((string) filemtime(PUBLIC_PATH . 'admin/css/admin.css')) ?>">
</head>
<body class="login-body">
<main class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <span class="brand-mark" aria-hidden="true">AH</span>
            <div>
                <strong><?= e($company) ?></strong>
                <small>Content Management System</small>
            </div>
        </div>

        <h1>Sign in to the admin panel</h1>
        <p class="login-lead">Manage website content, applications and inquiries.</p>

        <?php if ($error !== null): ?>
            <div class="alert alert-danger" role="alert"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if (has_flash()): ?>
            <?php foreach (flash_messages() as $flash): ?>
                <div class="alert alert-<?= e($flash['type'] === 'error' ? 'danger' : $flash['type']) ?>" role="status">
                    <?= e($flash['message']) ?>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <form method="post" action="<?= e(url('/admin/login')) ?>" class="form" novalidate>
            <?= csrf_field() ?>

            <div class="field">
                <label for="email">Email address</label>
                <input type="email" id="email" name="email" value="<?= e($emailValue) ?>"
                       autocomplete="username" required autofocus
                       <?= $error !== null ? 'aria-invalid="true"' : '' ?>>
            </div>

            <div class="field">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" autocomplete="current-password" required>
            </div>

            <label class="checkbox">
                <input type="checkbox" name="remember" value="1">
                <span>Keep me signed in for 30 days</span>
            </label>

            <button type="submit" class="btn btn-primary btn-block">Sign in</button>
        </form>

        <p class="login-help">
            Trouble signing in? Contact the site owner or your hosting administrator.
        </p>
    </div>

    <p class="login-foot">&copy; <?= e(date('Y')) ?> <?= e($company) ?></p>
</main>
</body>
</html>
