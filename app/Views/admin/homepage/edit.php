<?php

declare(strict_types=1);

$section = $section ?? [];
?>
<section class="page-head">
    <div>
        <p class="crumb"><a href="<?= e(url('/admin/homepage')) ?>">&larr; Homepage sections</a></p>
        <h2>Edit: <?= e((string) ($section['title'] ?: $section['section_key'])) ?></h2>
        <p>Section key <code><?= e((string) $section['section_key']) ?></code> · layout <code><?= e((string) $section['layout']) ?></code></p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('/admin/homepage')) ?>">Cancel</a>
</section>

<form class="panel form-grid" method="post" action="<?= e(url('/admin/homepage/' . (int) $section['id'])) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <div class="field field-wide">
        <label for="h-title">Heading</label>
        <input id="h-title" name="title" type="text" maxlength="190" value="<?= e((string) ($section['title'] ?? '')) ?>">
    </div>

    <div class="field field-wide">
        <label for="h-subtitle">Sub-heading / eyebrow</label>
        <input id="h-subtitle" name="subtitle" type="text" maxlength="255" value="<?= e((string) ($section['subtitle'] ?? '')) ?>">
    </div>

    <div class="field field-wide">
        <label for="h-description">Description</label>
        <textarea id="h-description" name="description" rows="5" maxlength="2000"><?= e((string) ($section['description'] ?? '')) ?></textarea>
        <p class="hint">For the intro section, separate paragraphs with a blank line. Plain text is escaped on the website.</p>
    </div>

    <div class="field">
        <label for="h-image">Foreground image</label>
        <?php if (!empty($section['image'])): ?>
            <div class="image-preview"><img src="<?= e(url((string) $section['image'])) ?>" alt=""><span class="muted"><?= e((string) $section['image']) ?></span></div>
        <?php endif; ?>
        <input type="hidden" name="_existing_image" value="<?= e((string) ($section['image'] ?? '')) ?>">
        <input id="h-image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
    </div>

    <div class="field">
        <label for="h-bg">Background image</label>
        <?php if (!empty($section['background_image'])): ?>
            <div class="image-preview"><img src="<?= e(url((string) $section['background_image'])) ?>" alt=""><span class="muted"><?= e((string) $section['background_image']) ?></span></div>
        <?php endif; ?>
        <input type="hidden" name="_existing_background_image" value="<?= e((string) ($section['background_image'] ?? '')) ?>">
        <input id="h-bg" name="background_image" type="file" accept="image/jpeg,image/png,image/gif,image/webp">
        <p class="hint">Used by the hero. A dark overlay keeps text readable.</p>
    </div>

    <div class="field">
        <label for="h-overlay">Hero overlay opacity (0–100)</label>
        <input id="h-overlay" name="overlay_opacity" type="number" min="0" max="100" value="<?= (int) $section['overlay_opacity'] ?>">
    </div>

    <div class="field">
        <label for="h-align">Text alignment</label>
        <select id="h-align" name="text_alignment">
            <?php foreach (['left' => 'Left', 'center' => 'Center', 'right' => 'Right'] as $value => $label): ?>
                <option value="<?= e($value) ?>" <?= $section['text_alignment'] === $value ? 'selected' : '' ?>><?= e($label) ?></option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label for="h-limit">Number of items</label>
        <input id="h-limit" name="item_limit" type="number" min="0" max="24" value="<?= (int) $section['item_limit'] ?>">
        <p class="hint">Used by sections that display lists (services, universities, posts…). 0 means no limit.</p>
    </div>

    <div class="field">
        <label for="h-sort">Sort order</label>
        <input id="h-sort" name="sort_order" type="number" value="<?= (int) $section['sort_order'] ?>">
    </div>

    <?php for ($i = 1; $i <= 3; $i++): ?>
        <?php $suffix = $i === 1 ? '' : (string) $i; ?>
        <div class="field">
            <label for="h-btn<?= $suffix ?>-text">Button <?= $i ?> label</label>
            <input id="h-btn<?= $suffix ?>-text" name="button<?= $suffix ?>_text" type="text" maxlength="60" value="<?= e((string) ($section['button' . $suffix . '_text'] ?? '')) ?>">
        </div>
        <div class="field">
            <label for="h-btn<?= $suffix ?>-url">Button <?= $i ?> link</label>
            <input id="h-btn<?= $suffix ?>-url" name="button<?= $suffix ?>_url" type="text" maxlength="255" value="<?= e((string) ($section['button' . $suffix . '_url'] ?? '')) ?>">
        </div>
    <?php endfor; ?>

    <div class="field field-wide">
        <label class="checkbox">
            <input type="checkbox" name="is_enabled" value="1" <?= (int) $section['is_enabled'] === 1 ? 'checked' : '' ?>>
            <span>Show this section on the homepage</span>
        </label>
    </div>

    <div class="form-actions field-wide">
        <button class="btn btn-primary" type="submit">Save section</button>
        <a class="btn btn-outline" href="<?= e(url('/admin/homepage')) ?>">Cancel</a>
    </div>
</form>
