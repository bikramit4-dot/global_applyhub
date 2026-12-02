<?php

declare(strict_types=1);

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'Gallery')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Moments from our office, events and student journeys.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($albums !== []): ?>
            <div class="album-row">
                <?php foreach ($albums as $album): ?>
                    <a class="album-card" href="<?= e(url('/gallery/' . $album['slug'])) ?>">
                            <?php
                            $albumCover = (string) ($album['cover_image'] ?? '');
                            if ($albumCover === '' || !is_file(PUBLIC_PATH . ltrim($albumCover, '/'))) {
                                $albumCover = photo_for('gallery', (string) $album['slug']);
                            }
                            ?>
                            <img src="<?= e(url($albumCover)) ?>" alt="" loading="lazy" width="480" height="300">
                        <span class="album-card-body">
                            <strong><?= e((string) $album['title']) ?></strong>
                            <small><?= e((string) $album['category']) ?></small>
                        </span>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($categories !== []): ?>
            <div class="chip-row">
                <a class="chip<?= $activeCategory === '' ? ' is-active' : '' ?>" href="<?= e(url('/gallery')) ?>">All photos</a>
                <?php foreach ($categories as $category): ?>
                    <a class="chip<?= $activeCategory === $category ? ' is-active' : '' ?>"
                       href="<?= e(url('/gallery?category=' . urlencode($category))) ?>"><?= e($category) ?></a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($images === []): ?>
            <div class="gallery-grid">
                <?php foreach (['student-event', 'student-community', 'campus-life'] as $stockKey): ?>
                    <?php $stockPhoto = photo_for('gallery', $stockKey); ?>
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
