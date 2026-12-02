<?php

declare(strict_types=1);

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'Study Destinations')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Compare education systems, costs, work rights and visa pathways before you decide.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ($countries === []): ?>
            <div class="empty-panel">
                <?= icon('globe', 'icon', 34) ?>
                <h2>Destinations coming soon</h2>
                <p>Our destination guides are being prepared. <a href="<?= e(url('/contact')) ?>">Contact us</a> and we will answer your questions directly.</p>
            </div>
        <?php else: ?>
            <div class="card-grid">
                <?php foreach ($countries as $country): ?>
                    <?php
                    $countryImage = (string) ($country['image'] ?? '');
                    if ($countryImage === '' || !is_file(PUBLIC_PATH . ltrim($countryImage, '/'))) {
                        $countryImage = photo_for('destination', (string) $country['slug']);
                    }
                    ?>
                    <article class="country-card">
                        <div class="country-media">
                            <img src="<?= e(url($countryImage)) ?>" alt="<?= e((string) $country['name']) ?>" loading="lazy" width="480" height="320">
                        </div>
                        <div class="country-body">
                            <h3><a href="<?= e(url('/destinations/' . $country['slug'])) ?>"><?= e((string) $country['name']) ?></a></h3>
                            <p><?= e(excerpt((string) ($country['short_description'] ?? ''), 130)) ?></p>
                            <a class="link-arrow" href="<?= e(url('/destinations/' . $country['slug'])) ?>">Study in <?= e((string) $country['name']) ?> <?= icon('arrow-right', 'icon', 16) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Unsure which country suits you?</h2>
            <p>We compare cost, course options and long-term plans with you — not for you.</p>
        </div>
        <a class="btn btn-accent btn-lg" href="<?= e(url('/contact')) ?>">Talk to a Counsellor</a>
    </div>
</section>
