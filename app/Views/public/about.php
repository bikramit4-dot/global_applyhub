<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;
use ApplyHub\Models\Content;

$director = Content::director();
$team = Content::team(8, true);
?>
<section class="page-hero">
    <div class="container">
        <p class="eyebrow eyebrow-light">About us</p>
        <h1><?= e((string) $page['title']) ?></h1>
        <?php if (trim((string) $page['subtitle']) !== ''): ?>
            <p class="page-hero-lead"><?= e((string) $page['subtitle']) ?></p>
        <?php endif; ?>
    </div>
</section>

<?php foreach ($sections as $section): ?>
    <?php
    $key = (string) $section['section_key'];
    $content = (string) ($section['content'] ?? '');
    $lines = lines_to_array($content);
    ?>
    <?php if ($key === 'who_we_are'): ?>
        <section class="section">
            <div class="container split">
                <div class="split-media">
                    <img src="<?= e(url(photo_for('director'))) ?>" alt="Counsellors collaborating on a student plan" loading="lazy" width="640" height="520">
                </div>
                <div class="split-body">
                    <h2 class="section-title"><?= e((string) $section['title']) ?></h2>
                    <div class="prose"><?= nl2br(e($content)) ?></div>
                </div>
            </div>
        </section>
    <?php elseif ($key === 'values'): ?>
        <section class="section section-light">
            <div class="container">
                <header class="section-head">
                    <h2 class="section-title"><?= e((string) $section['title']) ?></h2>
                </header>
                <ul class="value-grid">
                    <?php foreach ($lines as $line): ?>
                        <li class="value-item"><?= icon('check', 'icon', 20) ?><span><?= e($line) ?></span></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </section>
    <?php elseif ($key === 'approach'): ?>
        <section class="section">
            <div class="container">
                <header class="section-head">
                    <h2 class="section-title"><?= e((string) $section['title']) ?></h2>
                </header>
                <ol class="step-list">
                    <?php foreach ($lines as $index => $line): ?>
                        <?php $stepText = preg_replace('/^\d+[\.\)]\s*/', '', $line) ?? $line; ?>
                        <li class="step-item">
                            <span class="step-number"><?= e((string) ($index + 1)) ?></span>
                            <span><?= e($stepText) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ol>
            </div>
        </section>
    <?php else: ?>
        <section class="section<?= $key === 'mission' || $key === 'vision' ? ' section-light' : '' ?>">
            <div class="container narrow">
                <h2 class="section-title"><?= e((string) $section['title']) ?></h2>
                <div class="prose">
                    <?= nl2br(e($content)) ?>
                </div>
            </div>
        </section>
    <?php endif; ?>
<?php endforeach; ?>

<?php if ($director !== null): ?>
    <section class="section section-navy">
        <div class="container split split-director">
            <div class="split-media">
                <?php $photo = (string) ($director['photo'] ?? ''); ?>
                <?php if ($photo !== '' && is_file(PUBLIC_PATH . ltrim($photo, '/'))): ?>
                    <img src="<?= e(url($photo)) ?>" alt="<?= e((string) $director['name']) ?>" loading="lazy" width="420" height="480">
                <?php else: ?>
                    <img src="<?= e(url(photo_for('director'))) ?>" alt="Counsellors collaborating on a student plan" loading="lazy" width="420" height="480">
                    <p class="photo-caption">Illustrative counselling team photo</p>
                <?php endif; ?>
            </div>
            <div class="split-body">
                <p class="eyebrow eyebrow-light">Message from our Director</p>
                <h2 class="section-title section-title-light"><?= e((string) ($director['heading'] ?: 'A message from our Director')) ?></h2>
                <div class="prose prose-light">
                    <?= nl2br(e((string) $director['message'])) ?>
                </div>
                <p class="director-sign">
                    <strong><?= e((string) $director['name']) ?></strong>
                    <span><?= e((string) $director['designation']) ?></span>
                </p>
            </div>
        </div>
    </section>
<?php endif; ?>

<?php if ($team !== []): ?>
    <section class="section">
        <div class="container">
            <header class="section-head">
                <p class="eyebrow">Our people</p>
                <h2 class="section-title">Meet the team</h2>
                <p class="section-lead">Counsellors and support staff who work with students every day.</p>
            </header>
            <div class="team-grid">
                <?php foreach ($team as $member): ?>
                    <?php $memberPhoto = (string) ($member['photo'] ?? ''); ?>
                    <article class="team-card">
                        <div class="team-photo">
                            <?php if ($memberPhoto !== '' && is_file(PUBLIC_PATH . ltrim($memberPhoto, '/'))): ?>
                                <img src="<?= e(url($memberPhoto)) ?>" alt="<?= e((string) $member['full_name']) ?>" loading="lazy" width="320" height="320">
                            <?php else: ?>
                                <div class="media-placeholder media-placeholder-sm" aria-hidden="true"><?= icon('users', 'icon', 40) ?></div>
                            <?php endif; ?>
                        </div>
                        <h3><?= e((string) $member['full_name']) ?></h3>
                        <p class="muted"><?= e((string) $member['designation']) ?></p>
                        <?php if (trim((string) $member['short_bio']) !== ''): ?>
                            <p class="team-bio"><?= e((string) $member['short_bio']) ?></p>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>

<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2>Ready to take the first step?</h2>
            <p>Book a free consultation and talk through your options with a counsellor.</p>
        </div>
        <a class="btn btn-accent btn-lg" href="<?= e(url('/apply')) ?>">Apply Now</a>
    </div>
</section>
