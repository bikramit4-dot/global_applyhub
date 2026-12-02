<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'Our Services')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Practical support from your first question to your first day on campus.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <form class="filter-bar" method="get" action="<?= e(url('/services')) ?>" role="search">
            <div class="filter-search">
                <label class="visually-hidden" for="service-search">Search services</label>
                <input id="service-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search services…">
            </div>
            <button class="btn btn-primary" type="submit"><?= icon('search', 'icon', 18) ?> Search</button>
            <?php if ($search !== ''): ?>
                <a class="btn btn-outline" href="<?= e(url('/services')) ?>">Clear</a>
            <?php endif; ?>
        </form>

        <?php if ($services === []): ?>
            <div class="empty-panel">
                <?= icon('compass', 'icon', 34) ?>
                <h2>No services found</h2>
                <p>Try a different search term, or <a href="<?= e(url('/contact')) ?>">talk to a counsellor</a> about what you need.</p>
            </div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($services as $service): ?>
                        <?php
                        $servicePhoto = (string) ($service['image'] ?? '');
                        if ($servicePhoto === '' || !is_file(PUBLIC_PATH . ltrim($servicePhoto, '/'))) {
                            $servicePhoto = photo_for('service', (string) $service['slug']);
                        }
                        ?>
                    <article class="service-card">
                            <div class="service-card-photo"><img src="<?= e(url($servicePhoto)) ?>" alt="" loading="lazy" width="480" height="300"></div>
                        <span class="service-icon"><?= icon((string) ($service['icon'] ?: 'compass'), 'icon', 24) ?></span>
                        <h3><a href="<?= e(url('/services/' . $service['slug'])) ?>"><?= e((string) $service['title']) ?></a></h3>
                        <p><?= e(excerpt((string) ($service['short_description'] ?? ''), 150)) ?></p>
                        <a class="link-arrow" href="<?= e(url('/services/' . $service['slug'])) ?>">Learn more <?= icon('arrow-right', 'icon', 16) ?></a>
                    </article>
                <?php endforeach; ?>
            </div>

            <?= pagination_links($meta, '/services') ?>
        <?php endif; ?>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Not sure where to start?</h2>
            <p>Book a free consultation and we will explain your options honestly.</p>
        </div>
        <a class="btn btn-accent btn-lg" href="<?= e(url('/contact')) ?>">Book a Free Consultation</a>
    </div>
</section>
