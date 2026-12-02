<?php

declare(strict_types=1);

$sections = [
    'Admission requirements' => (string) ($university['admission_requirements'] ?? ''),
    'English requirements' => (string) ($university['english_requirements'] ?? ''),
    'Tuition and fees' => (string) ($university['tuition_info'] ?? ''),
    'How to apply' => (string) ($university['application_info'] ?? ''),
];
$sections = array_filter($sections, static fn (string $v): bool => trim($v) !== '');
$coverImage = (string) ($university['cover_image'] ?? '');
if ($coverImage === '' || !is_file(PUBLIC_PATH . ltrim($coverImage, '/'))) {
    $coverImage = photo_for('university', (string) $university['slug']);
}
?>
<section class="page-hero page-hero-image"
    style="background-image:linear-gradient(120deg, rgba(247,243,249,.9), rgba(226,236,249,.78)), url('<?= e(url($coverImage)) ?>')">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) $university['name']) ?></h1>
        <p class="page-hero-lead">
            <?= e((string) ($university['city'] ?? '')) ?><?= !empty($university['city']) ? ', ' : '' ?><?= e((string) $university['country_name']) ?>
        </p>
    </div>
</section>

<section class="section">
    <div class="container">
        <?php if ((int) $university['is_verified'] === 0): ?>
            <div class="notice">
                <?= icon('shield', 'icon', 20) ?>
                <p><strong>Demo record.</strong> This is sample content supplied with the CMS, not a confirmed partner institution. Verify every detail with the university before relying on it.</p>
            </div>
        <?php endif; ?>

        <div class="detail-layout">
            <div class="detail-main prose">
                <?= sanitize_html((string) ($university['description'] ?? '')) ?>

                <?php if ($levels !== [] || $categories !== []): ?>
                    <div class="page-block">
                        <h2>Study options</h2>
                        <div class="fact-grid">
                            <?php if ($levels !== []): ?>
                                <div class="fact-card">
                                    <h3>Levels offered</h3>
                                    <ul class="tag-list">
                                        <?php foreach ($levels as $level): ?><li class="tag"><?= e($level) ?></li><?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                            <?php if ($categories !== []): ?>
                                <div class="fact-card">
                                    <h3>Subject areas</h3>
                                    <ul class="tag-list">
                                        <?php foreach ($categories as $category): ?><li class="tag"><?= e($category) ?></li><?php endforeach; ?>
                                    </ul>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <?php foreach ($sections as $label => $value): ?>
                    <div class="page-block">
                        <h2><?= e((string) $label) ?></h2>
                        <?= sanitize_html(nl2br(e($value))) ?>
                    </div>
                <?php endforeach; ?>

                <?php if ($programs !== []): ?>
                    <div class="page-block">
                        <h2>Programs</h2>
                        <div class="table-wrap">
                            <table class="data-table">
                                <thead>
                                    <tr><th>Program</th><th>Level</th><th>Duration</th><th>Tuition</th></tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($programs as $program): ?>
                                        <tr>
                                            <td><?= e((string) $program['name']) ?></td>
                                            <td><?= e((string) ($program['level'] ?? '')) ?></td>
                                            <td><?= e((string) ($program['duration'] ?? '')) ?></td>
                                            <td><?= e((string) ($program['tuition_fee'] ?? '')) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <aside class="detail-side">
                <div class="side-card">
                    <h2>At a glance</h2>
                    <dl class="fact-list">
                        <dt>Country</dt>
                        <dd><a href="<?= e(url('/destinations/' . $university['country_slug'])) ?>"><?= e((string) $university['country_name']) ?></a></dd>
                        <?php if (!empty($university['city'])): ?><dt>City</dt><dd><?= e((string) $university['city']) ?></dd><?php endif; ?>
                        <?php if (!empty($university['study_levels'])): ?><dt>Levels</dt><dd><?= e((string) $university['study_levels']) ?></dd><?php endif; ?>
                        <?php if (!empty($university['website'])): ?>
                            <dt>Website</dt>
                            <dd><a href="<?= e((string) $university['website']) ?>" target="_blank" rel="noopener nofollow">Visit official site</a></dd>
                        <?php endif; ?>
                    </dl>
                    <a class="btn btn-accent btn-block" href="<?= e(url('/apply')) ?>">Apply through Apply Hub</a>
                    <a class="btn btn-outline btn-block" href="<?= e(url('/contact')) ?>">Ask about this university</a>
                </div>
            </aside>
        </div>
    </div>
</section>
