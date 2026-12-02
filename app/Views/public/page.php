<?php

declare(strict_types=1);
?>
<section class="page-hero">
    <div class="container">
        <h1><?= e((string) $page['title']) ?></h1>
        <?php if (trim((string) $page['subtitle']) !== ''): ?>
            <p class="page-hero-lead"><?= e((string) $page['subtitle']) ?></p>
        <?php endif; ?>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <?php if (trim((string) $page['content']) !== ''): ?>
            <div class="prose">
                <?= sanitize_html((string) $page['content']) ?>
            </div>
        <?php endif; ?>

        <?php foreach ($sections as $section): ?>
            <div class="page-block">
                <?php if (trim((string) $section['title']) !== ''): ?>
                    <h2 class="section-title"><?= e((string) $section['title']) ?></h2>
                <?php endif; ?>
                <div class="prose"><?= nl2br(e((string) $section['content'])) ?></div>
            </div>
        <?php endforeach; ?>
    </div>
</section>
