<?php

declare(strict_types=1);

$postImage = (string) ($post['featured_image'] ?? '');
if ($postImage === '' || !is_file(PUBLIC_PATH . ltrim($postImage, '/'))) {
    $postImage = photo_for('blog', (string) ($post['category_slug'] ?? $post['slug']));
}
?>
<article>
    <section class="page-hero">
        <div class="container">
            <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
            <p class="eyebrow eyebrow-light"><?= e((string) ($post['category_name'] ?: 'Article')) ?></p>
            <h1><?= e((string) $post['title']) ?></h1>
            <p class="page-hero-lead">
                <?= e(format_date((string) $post['published_at'], 'j F Y')) ?>
                <?php if (!empty($post['author_name'])): ?> · <?= e((string) $post['author_name']) ?><?php endif; ?>
            </p>
        </div>
    </section>

    <section class="section">
        <div class="container narrow">
            <img class="article-image" src="<?= e(url($postImage)) ?>" alt="" loading="lazy">

            <?php if (trim((string) ($post['excerpt'] ?? '')) !== ''): ?>
                <p class="article-lead"><?= e((string) $post['excerpt']) ?></p>
            <?php endif; ?>

            <div class="prose article-body">
                <?= sanitize_html((string) ($post['content'] ?? '')) ?>
            </div>

            <?php if ($tags !== []): ?>
                <ul class="tag-list article-tags">
                    <?php foreach ($tags as $tag): ?>
                        <li class="tag"><?= e((string) $tag['name']) ?></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="article-cta">
                <div>
                    <h2>Planning your next step?</h2>
                    <p>Talk to a counsellor about your options — the first consultation is free.</p>
                </div>
                <a class="btn btn-accent" href="<?= e(url('/apply')) ?>">Apply Now</a>
            </div>
        </div>
    </section>
</article>

<?php if ($related !== []): ?>
    <section class="section section-light">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">Keep reading</p>
                <h2 class="section-title">Related articles</h2>
            </div>
            <div class="card-grid">
                <?php foreach ($related as $item): ?>
                    <article class="post-tile post-tile-plain">
                        <div class="post-tile-body">
                            <p class="post-meta"><?= e((string) ($item['category_name'] ?: 'News')) ?></p>
                            <h3><a href="<?= e(url('/blog/' . $item['slug'])) ?>"><?= e((string) $item['title']) ?></a></h3>
                            <p><?= e(excerpt((string) ($item['excerpt'] ?? ''), 110)) ?></p>
                            <a class="link-arrow" href="<?= e(url('/blog/' . $item['slug'])) ?>">Read <?= icon('arrow-right', 'icon', 16) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
