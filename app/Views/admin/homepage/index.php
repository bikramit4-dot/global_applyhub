<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <h2>Homepage</h2>
        <p>Every section of the home page, in display order. Edit the text, images, buttons and visibility.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('/')) ?>" target="_blank" rel="noopener"><?= icon('eye', 'icon', 16) ?> View homepage</a>
</section>

<section class="panel">
    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th>Section</th><th>Key</th><th>Layout</th><th>Items</th><th>Visible</th><th>Order</th><th>Actions</th></tr>
            </thead>
            <tbody>
                <?php foreach ($sections as $section): ?>
                    <tr>
                        <td>
                            <strong><?= e((string) ($section['title'] ?: status_label((string) $section['section_key']))) ?></strong>
                            <small><?= e(excerpt((string) ($section['description'] ?? ''), 70)) ?></small>
                        </td>
                        <td><code><?= e((string) $section['section_key']) ?></code></td>
                        <td><?= e(status_label((string) $section['layout'])) ?></td>
                        <td><?= (int) $section['item_limit'] ?></td>
                        <td><span class="badge <?= (int) $section['is_enabled'] === 1 ? 'badge-yes' : 'badge-no' ?>"><?= (int) $section['is_enabled'] === 1 ? 'Yes' : 'No' ?></span></td>
                        <td><?= (int) $section['sort_order'] ?></td>
                        <td class="table-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/homepage/' . (int) $section['id'] . '/edit')) ?>">Edit</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<div class="panel">
    <div class="panel-body">
        <h3>How the homepage is assembled</h3>
        <p class="muted">The hero, intro, services, destinations, universities, testimonials, call-to-action and latest-news sections all read from this list. Disable a section to hide it without deleting content. Lists show published items only, limited by each section's item count.</p>
    </div>
</div>
