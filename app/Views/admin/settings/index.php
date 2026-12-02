<?php

declare(strict_types=1);

use ApplyHub\Models\Content;

$groupLabels = [
    'general' => 'General',
    'contact' => 'Contact details',
    'social' => 'Social profiles',
    'footer' => 'Footer',
    'system' => 'System',
    'email' => 'Email / SMTP',
    'seo' => 'SEO and analytics',
];
$groupOrder = ['general', 'contact', 'social', 'footer', 'email', 'seo', 'system'];
$groups = $groups ?? [];
uksort($groups, static function (string $a, string $b) use ($groupOrder): int {
    $ai = array_search($a, $groupOrder, true);
    $bi = array_search($b, $groupOrder, true);
    return ($ai === false ? 99 : $ai) <=> ($bi === false ? 99 : $bi);
});
?>
<section class="page-head">
    <div>
        <h2>Website Settings</h2>
        <p>Company details, contact information, email and SEO defaults. Changes appear on the public site immediately.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('eye', 'icon', 16) ?> View site</a>
</section>

<div class="settings-layout">
    <nav class="settings-nav" aria-label="Settings sections">
        <?php foreach ($groups as $group => $rows): ?>
            <a href="#group-<?= e($group) ?>"><?= e($groupLabels[$group] ?? ucfirst($group)) ?></a>
        <?php endforeach; ?>
    </nav>

    <form class="settings-form" method="post" action="<?= e(url('/admin/settings')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>

        <?php foreach ($groups as $group => $rows): ?>
            <section class="panel" id="group-<?= e($group) ?>">
                <header class="panel-head">
                    <h3><?= e($groupLabels[$group] ?? ucfirst($group)) ?></h3>
                    <input type="hidden" name="_groups[]" value="<?= e($group) ?>">
                </header>

                <div class="form-grid">
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $key = (string) $row['setting_key'];
                        $type = (string) $row['input_type'];
                        $current = (string) ($row['setting_value'] ?? '');
                        $label = (string) ($row['label'] ?: ucwords(str_replace('_', ' ', $key)));
                        $help = (string) ($row['help_text'] ?? '');
                        $wide = in_array($type, ['textarea', 'image'], true);
                        ?>
                        <div class="field<?= $wide ? ' field-wide' : '' ?>">
                            <label for="s-<?= e($key) ?>"><?= e($label) ?></label>

                            <?php if ($type === 'toggle'): ?>
                                <label class="checkbox">
                                    <input type="checkbox" id="s-<?= e($key) ?>" name="settings[<?= e($key) ?>]" value="1" <?= in_array(strtolower($current), ['1', 'true', 'yes', 'on'], true) ? 'checked' : '' ?>>
                                    <span>Enabled</span>
                                </label>

                            <?php elseif ($type === 'textarea'): ?>
                                <textarea id="s-<?= e($key) ?>" name="settings[<?= e($key) ?>]" rows="3"><?= e($current) ?></textarea>

                            <?php elseif ($type === 'image'): ?>
                                <?php if ($current !== ''): ?>
                                    <div class="image-preview">
                                        <img src="<?= e(url($current)) ?>" alt="">
                                        <span class="muted">Current file: <?= e($current) ?></span>
                                    </div>
                                <?php endif; ?>
                                <input type="file" id="s-<?= e($key) ?>" name="setting_files[<?= e($key) ?>]" accept="image/jpeg,image/png,image/gif,image/webp">
                                <p class="hint">Upload a new file to replace this one.</p>

                            <?php elseif ($type === 'select'): ?>
                                <select id="s-<?= e($key) ?>" name="settings[<?= e($key) ?>]">
                                    <?php
                                    $choices = match ($key) {
                                        'smtp_encryption' => ['tls' => 'TLS (recommended)', 'ssl' => 'SSL', 'none' => 'None'],
                                        default => ['1' => 'Enabled', '0' => 'Disabled'],
                                    };
                                    ?>
                                    <?php foreach ($choices as $choiceValue => $choiceLabel): ?>
                                        <option value="<?= e($choiceValue) ?>" <?= $current === (string) $choiceValue ? 'selected' : '' ?>><?= e($choiceLabel) ?></option>
                                    <?php endforeach; ?>
                                </select>

                            <?php elseif ($type === 'password'): ?>
                                <input id="s-<?= e($key) ?>" name="settings[<?= e($key) ?>]" type="password" autocomplete="new-password" placeholder="<?= $current !== '' ? 'Stored — leave blank to keep' : 'Not set' ?>">

                            <?php else: ?>
                                <input id="s-<?= e($key) ?>" name="settings[<?= e($key) ?>]" type="<?= $key === 'admin_notification_email' || str_ends_with($key, '_email') || $key === 'email' ? 'email' : 'text' ?>" value="<?= e($current) ?>">
                            <?php endif; ?>

                            <?php if ($help !== ''): ?><p class="hint"><?= e($help) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </section>
        <?php endforeach; ?>

        <div class="sticky-actions">
            <button class="btn btn-primary" type="submit">Save all settings</button>
        </div>
    </form>
</div>

<section class="panel">
    <header class="panel-head">
        <h3>Test email connection</h3>
    </header>
    <div class="panel-body">
        <p class="muted">When no SMTP host is set, emails are written to <code>storage/mail/</code> instead of being sent — useful while setting up.</p>
        <form method="post" action="<?= e(url('/admin/settings/test-mail')) ?>">
            <?= csrf_field() ?>
            <button class="btn btn-outline" type="submit">Test SMTP connection</button>
        </form>
    </div>
</section>
