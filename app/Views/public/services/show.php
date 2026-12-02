<?php

declare(strict_types=1);

$servicePhoto = (string) ($service['image'] ?? '');
if ($servicePhoto === '' || !is_file(PUBLIC_PATH . ltrim($servicePhoto, '/'))) {
    $servicePhoto = photo_for('service', (string) $service['slug']);
}
?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) $service['title']) ?></h1>
        <?php if (trim((string) ($service['short_description'] ?? '')) !== ''): ?>
            <p class="page-hero-lead"><?= e((string) $service['short_description']) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="detail-layout">
            <div class="detail-main prose">
                <?= sanitize_html((string) ($service['description'] ?? '')) ?>

                <?php if ($benefits !== []): ?>
                    <div class="page-block">
                        <h2>What you get</h2>
                        <ul class="check-list">
                            <?php foreach ($benefits as $benefit): ?>
                                <li><?= icon('check', 'icon', 18) ?><span><?= e($benefit) ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="detail-side">
                <img class="detail-image" src="<?= e(url($servicePhoto)) ?>" alt="" loading="lazy">
                <div class="side-card">
                    <h2>Ready to begin?</h2>
                    <p>Tell us about your background and goals. A counsellor will reply with realistic next steps.</p>
                    <a class="btn btn-accent btn-block" href="<?= e(url('/apply')) ?>">Apply Now</a>
                    <a class="btn btn-outline btn-block" href="<?= e(url('/contact')) ?>">Ask a Question</a>
                </div>
            </aside>
        </div>
    </div>
</section>

<?php if ($related !== []): ?>
    <section class="section section-light">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">More support</p>
                <h2 class="section-title">Other services</h2>
            </div>
            <div class="card-grid">
                <?php foreach ($related as $item): ?>
                    <article class="service-card">
                        <span class="service-icon"><?= icon((string) ($item['icon'] ?: 'compass'), 'icon', 24) ?></span>
                        <h3><a href="<?= e(url('/services/' . $item['slug'])) ?>"><?= e((string) $item['title']) ?></a></h3>
                        <p><?= e(excerpt((string) ($item['short_description'] ?? ''), 120)) ?></p>
                        <a class="link-arrow" href="<?= e(url('/services/' . $item['slug'])) ?>">Learn more <?= icon('arrow-right', 'icon', 16) ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
