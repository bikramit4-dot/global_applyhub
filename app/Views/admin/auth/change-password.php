<?php

declare(strict_types=1);

$minLength = (int) config('app.security.password_min_length', 10);
?>
<section class="page-head">
    <div>
        <h2>Change your password</h2>
        <p>Choose a strong password you do not use anywhere else. You will be signed out afterwards.</p>
    </div>
</section>

<section class="panel panel-narrow">
    <?php if (($errors ?? []) !== []): ?>
        <div class="alert alert-danger">
            <ul>
                <?php foreach ($errors as $message): ?>
                    <li><?= e((string) $message) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(url('/admin/change-password')) ?>" class="form">
        <?= csrf_field() ?>

        <div class="field">
            <label for="current_password">Current password</label>
            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
        </div>

        <div class="field">
            <label for="new_password">New password</label>
            <input type="password" id="new_password" name="new_password" autocomplete="new-password"
                   minlength="<?= e((string) $minLength) ?>" required>
            <p class="hint">At least <?= e((string) $minLength) ?> characters. A short phrase is easier to remember and harder to guess.</p>
        </div>

        <div class="field">
            <label for="new_password_confirmation">Confirm new password</label>
            <input type="password" id="new_password_confirmation" name="new_password_confirmation" autocomplete="new-password" required>
        </div>

        <button type="submit" class="btn btn-primary">Update password</button>
    </form>
</section>
