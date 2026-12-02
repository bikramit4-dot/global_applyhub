<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <h2>Media Library</h2>
        <p><?= (int) $meta['total'] ?> uploaded image<?= (int) $meta['total'] === 1 ? '' : 's' ?>. Upload once, then paste the file path into any image field.</p>
    </div>
</section>

<section class="panel">
    <header class="panel-head"><h3>Upload images</h3></header>
    <form class="form-inline panel-body" method="post" action="<?= e(url('/admin/media')) ?>" enctype="multipart/form-data">
        <?= csrf_field() ?>
        <div class="field">
            <label for="media-files">Choose images</label>
            <input id="media-files" name="files[]" type="file" accept="image/jpeg,image/png,image/gif,image/webp" multiple required>
        </div>
        <div class="field">
            <label for="media-alt">Alt text (optional)</label>
            <input id="media-alt" name="alt_text" type="text" maxlength="255" placeholder="Describe the image">
        </div>
        <button class="btn btn-primary" type="submit">Upload</button>
    </form>
</section>

<?php if ($media === []): ?>
    <div class="panel">
        <div class="empty-state">
            <?= icon('image', 'icon', 32) ?>
            <h2>No images yet</h2>
            <p>Upload your logo, hero photos and team pictures here, then use them across the website.</p>
        </div>
    </div>
<?php else: ?>
    <div class="media-grid">
        <?php foreach ($media as $item): ?>
            <figure class="media-item">
                <div class="media-thumb">
                    <img src="<?= e(url((string) $item['path'])) ?>" alt="<?= e((string) ($item['alt_text'] ?? '')) ?>" loading="lazy">
                </div>
                <figcaption>
                    <strong><?= e((string) $item['original_name']) ?></strong>
                    <small>
                        <?= number_format(((int) $item['size_bytes']) / 1024, 0) ?> KB
                        <?php if (!empty($item['width'])): ?> · <?= (int) $item['width'] ?>×<?= (int) $item['height'] ?><?php endif; ?>
                    </small>
                    <input class="media-url" type="text" readonly value="<?= e((string) $item['path']) ?>" aria-label="File path">
                    <form method="post" action="<?= e(url('/admin/media/' . (int) $item['id'] . '/delete')) ?>" onsubmit="return confirm('Delete this image permanently?');">
                        <?= csrf_field() ?>
                        <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                    </form>
                </figcaption>
            </figure>
        <?php endforeach; ?>
    </div>

    <div class="table-foot">
        <span class="muted">Showing <?= (int) $meta['from'] ?>–<?= (int) $meta['to'] ?> of <?= (int) $meta['total'] ?></span>
        <?= pagination_links($meta, '/admin/media') ?>
    </div>
<?php endif; ?>
