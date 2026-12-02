<?php

declare(strict_types=1);

$countryHeroImage = (string) ($country['hero_image'] ?? '');
if ($countryHeroImage === '' || !is_file(PUBLIC_PATH . ltrim($countryHeroImage, '/'))) {
    $countryHeroImage = photo_for('destination', (string) $country['slug']);
}
?>
<section class="page-hero page-hero-image"
    style="background-image:linear-gradient(120deg, rgba(247,243,249,.9), rgba(226,236,249,.78)), url('<?= e(url($countryHeroImage)) ?>')">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1>Study in <?= e((string) $country['name']) ?></h1>
        <?php if (trim((string) ($country['short_description'] ?? '')) !== ''): ?>
            <p class="page-hero-lead"><?= e((string) $country['short_description']) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="detail-layout">
            <div class="detail-main prose">
                <?= sanitize_html((string) ($country['description'] ?? '')) ?>

                <?php if ($sections !== []): ?>
                    <div class="fact-grid page-block">
                        <?php foreach ($sections as $label => $value): ?>
                            <div class="fact-card">
                                <h2><?= e((string) $label) ?></h2>
                                <?php if (str_contains($value, "\n")): ?>
                                    <ul class="check-list check-list-tight">
                                        <?php foreach (lines_to_array($value) as $line): ?>
                                            <li><?= icon('check', 'icon', 16) ?><span><?= e($line) ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php elseif (strlen($value) > 120): ?>
                                    <p><?= e($value) ?></p>
                                <?php else: ?>
                                    <ul class="check-list check-list-tight">
                                        <?php foreach (csv_to_array($value) !== [] && !preg_match('/[.!?]$/', $value) && substr_count($value, ',') >= 2 ? csv_to_array($value) : [$value] as $line): ?>
                                            <li><?= icon('check', 'icon', 16) ?><span><?= e($line) ?></span></li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if (!empty($country['content_reviewed_at'])): ?>
                    <p class="review-note">Information reviewed <?= e(format_date((string) $country['content_reviewed_at'], 'j F Y')) ?>. Always confirm fees and visa rules with the institution and official government sources.</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<?php if ($universities !== []): ?>
    <section class="section section-light">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">Shortlist</p>
                <h2 class="section-title">Universities in <?= e((string) $country['name']) ?></h2>
                <p class="section-lead">A starting point for your research. Confirm every detail with the institution.</p>
            </div>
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
                                <p class="muted"><?= e((string) ($university['city'] ?? '')) ?><?= !empty($university['city']) ? ', ' : '' ?><?= e((string) $country['name']) ?></p>
                            </div>
                        </div>
                        <?php if (!empty($university['study_levels'])): ?>
                            <ul class="tag-list">
                                <?php foreach (csv_to_array((string) $university['study_levels']) as $level): ?>
                                    <li class="tag"><?= e($level) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('/universities/' . $university['slug'])) ?>">View university</a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($faqs !== []): ?>
    <section class="section">
        <div class="container narrow">
            <h2>Questions about studying in <?= e((string) $country['name']) ?></h2>
            <div class="faq-list">
                <?php foreach ($faqs as $faq): ?>
                    <details class="faq-item">
                        <summary><?= e((string) $faq['question']) ?></summary>
                        <div class="faq-answer prose"><?= sanitize_html((string) $faq['answer']) ?></div>
                    </details>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Want to apply to <?= e((string) $country['name']) ?>?</h2>
            <p>Start your application and we will check your documents against the requirements.</p>
        </div>
        <a class="btn btn-accent btn-lg" href="<?= e(url('/apply')) ?>">Apply Now</a>
    </div>
</section>
