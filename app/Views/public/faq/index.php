<?php

declare(strict_types=1);

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'Frequently Asked Questions')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Answers to the questions students ask us most.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <?php if ($groups === []): ?>
            <div class="empty-panel">
                <?= icon('book', 'icon', 34) ?>
                <h2>No questions published yet</h2>
                <p>Please <a href="<?= e(url('/contact')) ?>">contact us</a> and we will answer your question directly.</p>
            </div>
        <?php else: ?>
            <?php if (count($groups) > 1): ?>
                <div class="chip-row faq-chips">
                    <?php foreach (array_keys($groups) as $index => $category): ?>
                        <a class="chip" href="#faq-cat-<?= (int) $index ?>"><?= e((string) $category) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php foreach (array_values($groups) as $index => $items): ?>
                <div class="faq-group" id="faq-cat-<?= (int) $index ?>">
                    <h2><?= e((string) ($items[0]['category_name'] ?? 'General')) ?></h2>
                    <div class="faq-list">
                        <?php foreach ($items as $faq): ?>
                            <details class="faq-item">
                                <summary><?= e((string) $faq['question']) ?></summary>
                                <div class="faq-answer prose"><?= sanitize_html((string) $faq['answer']) ?></div>
                            </details>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>

        <div class="article-cta">
            <div>
                <h2>Still have a question?</h2>
                <p>Send us a message and a counsellor will reply.</p>
            </div>
            <a class="btn btn-accent" href="<?= e(url('/contact')) ?>">Contact Us</a>
        </div>
    </div>
</section>
