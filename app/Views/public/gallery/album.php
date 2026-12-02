<?php

declare(strict_types=1);

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <p class="eyebrow eyebrow-light"><?= e((string) $album['category']) ?></p>
        <h1><?= e((string) $album['title']) ?></h1>
        <?php if (trim((string) ($album['description'] ?? '')) !== ''): ?>
            <p class="page-hero-lead"><?= e((string) $album['description']) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($images === []): ?>
            <div class="gallery-grid">
                <?php foreach (['orientation', 'campus', 'students'] as $stockKey): ?>
                    <?php $stockPhoto = photo_for('gallery', $stockKey . '-' . $album['slug']); ?>
                    <figure class="gallery-item">
                        <img src="<?= e(url($stockPhoto)) ?>" alt="Illustrative student and campus scene" loading="lazy" width="480" height="360">
                        <figcaption>Illustrative stock photo</figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="gallery-grid">
                <?php foreach ($images as $image): ?>
                    <figure class="gallery-item">
                        <a href="<?= e(url((string) $image['image'])) ?>" data-lightbox data-caption="<?= e((string) ($image['caption'] ?? '')) ?>">
                            <img src="<?= e(url((string) $image['image'])) ?>" alt="<?= e((string) ($image['alt_text'] ?: ($image['caption'] ?? 'Gallery photo'))) ?>" loading="lazy">
                        </a>
                        <?php if (trim((string) ($image['caption'] ?? '')) !== ''): ?>
                            <figcaption><?= e((string) $image['caption']) ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <p class="back-link"><a class="link-arrow" href="<?= e(url('/gallery')) ?>">&larr; Back to gallery</a></p>
    </div>
</section>

<div class="lightbox" id="lightbox" role="dialog" aria-modal="true" aria-label="Photo viewer" hidden>
    <button class="lightbox-close" type="button" aria-label="Close photo viewer"><?= icon('close', 'icon', 26) ?></button>
    <button class="lightbox-prev" type="button" aria-label="Previous photo">&#8249;</button>
    <figure class="lightbox-figure">
        <img id="lightbox-image" src="" alt="">
        <figcaption id="lightbox-caption"></figcaption>
    </figure>
    <button class="lightbox-next" type="button" aria-label="Next photo">&#8250;</button>
</div>
