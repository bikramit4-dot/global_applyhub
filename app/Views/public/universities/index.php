<?php

declare(strict_types=1);

$sampleCount = 0;
foreach ($universities as $university) {
    if ((int) $university['is_verified'] === 0) {
        $sampleCount++;
    }
}
?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'University Directory')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Browse institutions by destination, study level and subject area.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="filter-bar filter-bar-stack" method="get" action="<?= e(url('/universities')) ?>">
            <div class="filter-grid">
                <div class="filter-field">
                    <label for="f-country">Destination</label>
                    <select id="f-country" name="country">
                        <option value="">All destinations</option>
                        <?php foreach ($countries as $country): ?>
                            <option value="<?= e((string) $country['slug']) ?>" <?= $filters['country'] === $country['slug'] ? 'selected' : '' ?>>
                                <?= e((string) $country['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="f-level">Study level</label>
                    <select id="f-level" name="level">
                        <option value="">All levels</option>
                        <?php foreach ($levels as $level): ?>
                            <option value="<?= e($level) ?>" <?= $filters['level'] === $level ? 'selected' : '' ?>><?= e($level) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="f-category">Subject area</label>
                    <select id="f-category" name="category">
                        <option value="">All subjects</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= e($category) ?>" <?= $filters['category'] === $category ? 'selected' : '' ?>><?= e($category) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-field">
                    <label for="f-search">University name or city</label>
                    <input id="f-search" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Search…">
                </div>
            </div>
            <div class="filter-actions">
                <button class="btn btn-primary" type="submit"><?= icon('search', 'icon', 18) ?> Apply filters</button>
                <a class="btn btn-outline" href="<?= e(url('/universities')) ?>">Reset</a>
            </div>
        </form>

        <p class="result-count">
            <?= (int) $meta['total'] ?> <?= $meta['total'] === 1 ? 'university' : 'universities' ?> found
            <?php if ($activeCountry !== null): ?> in <?= e((string) $activeCountry['name']) ?><?php endif; ?>
        </p>

        <?php if ($sampleCount > 0 && $meta['total'] === $sampleCount): ?>
            <div class="notice">
                <?= icon('shield', 'icon', 20) ?>
                <p><strong>Demo entries.</strong> These universities are sample records supplied with the CMS so the directory is not empty. They are not partner institutions. Replace them with verified information in the admin panel before publishing.</p>
            </div>
        <?php endif; ?>

        <?php if ($universities === []): ?>
            <div class="empty-panel">
                <?= icon('building', 'icon', 34) ?>
                <h2>No universities match those filters</h2>
                <p>Try a different combination, or <a href="<?= e(url('/contact')) ?>">ask us for a shortlist</a> based on your profile.</p>
            </div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($universities as $university): ?>
                        <?php
                        $universityPhoto = (string) ($university['cover_image'] ?? '');
                        if ($universityPhoto === '' || !is_file(PUBLIC_PATH . ltrim($universityPhoto, '/'))) {
                            $universityPhoto = photo_for('university', (string) $university['slug']);
                        }
                        ?>
                    <article class="university-card">
                            <div class="university-cover"><img src="<?= e(url($universityPhoto)) ?>" alt="" loading="lazy" width="480" height="300"></div>
                        <div class="university-head">
                            <span class="university-logo">
                                <?php if (!empty($university['logo'])): ?>
                                    <img src="<?= e(url((string) $university['logo'])) ?>" alt="<?= e((string) $university['name']) ?> logo" loading="lazy">
                                <?php else: ?>
                                    <?= icon('building', 'icon', 24) ?>
                                <?php endif; ?>
                            </span>
                            <div>
                                <h3><a href="<?= e(url('/universities/' . $university['slug'])) ?>"><?= e((string) $university['name']) ?></a></h3>
                                <p class="muted">
                                    <?= e((string) ($university['city'] ?? '')) ?><?= !empty($university['city']) ? ', ' : '' ?><?= e((string) $university['country_name']) ?>
                                </p>
                            </div>
                        </div>
                        <?php if ((int) $university['is_verified'] === 0): ?>
                            <span class="badge-note">Demo entry — not verified</span>
                        <?php endif; ?>
                        <p class="card-excerpt"><?= e(excerpt((string) ($university['description'] ?? ''), 130)) ?></p>
                        <?php if (!empty($university['study_levels'])): ?>
                            <ul class="tag-list">
                                <?php foreach (csv_to_array((string) $university['study_levels']) as $level): ?>
                                    <li class="tag"><?= e($level) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('/universities/' . $university['slug'])) ?>">View details</a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?= pagination_links($meta, '/universities') ?>
        <?php endif; ?>
    </div>
</section>
