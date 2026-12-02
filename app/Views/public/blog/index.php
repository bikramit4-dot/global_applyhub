<?php

declare(strict_types=1);

?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <h1><?= e((string) ($page['title'] ?? 'Blog & Events')) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($page['subtitle'] ?? 'Guides, funding advice, visa explainers and events from the Apply Hub team.')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="tab-bar" role="tablist">
            <a class="tab<?= $tab === 'posts' ? ' is-active' : '' ?>" href="<?= e(url('/blog')) ?>" role="tab" aria-selected="<?= $tab === 'posts' ? 'true' : 'false' ?>">Articles</a>
            <a class="tab<?= $tab === 'events' ? ' is-active' : '' ?>" href="<?= e(url('/blog?tab=events')) ?>" role="tab" aria-selected="<?= $tab === 'events' ? 'true' : 'false' ?>">Events</a>
        </div>

        <?php if ($tab === 'posts'): ?>
            <form class="filter-bar" method="get" action="<?= e(url('/blog')) ?>">
                <div class="filter-search">
                    <label class="visually-hidden" for="blog-search">Search articles</label>
                    <input id="blog-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search articles…">
                </div>
                <button class="btn btn-primary" type="submit"><?= icon('search', 'icon', 18) ?> Search</button>
            </form>

            <?php if ($categories !== []): ?>
                <div class="chip-row">
                    <a class="chip<?= $activeCategory === null ? ' is-active' : '' ?>" href="<?= e(url('/blog')) ?>">All topics</a>
                    <?php foreach ($categories as $category): ?>
                        <a class="chip<?= $activeCategory !== null && $activeCategory['id'] === $category['id'] ? ' is-active' : '' ?>"
                           href="<?= e(url('/blog?category=' . $category['slug'])) ?>"><?= e((string) $category['name']) ?></a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>

            <?php if ($posts === []): ?>
                <div class="empty-panel">
                    <?= icon('document', 'icon', 34) ?>
                    <h2>No articles found</h2>
                    <p>Try another topic or search term. We publish new guides regularly.</p>
                </div>
            <?php else: ?>
                <div class="post-tile-grid">
                    <?php foreach ($posts as $post): ?>
                        <?php
                        $postImage = (string) ($post['featured_image'] ?? '');
                        if ($postImage === '' || !is_file(PUBLIC_PATH . ltrim($postImage, '/'))) {
                            $postImage = photo_for('blog', (string) ($post['category_slug'] ?? $post['slug']));
                        }
                        ?>
                        <article class="post-tile">
                            <a class="post-tile-media" href="<?= e(url('/blog/' . $post['slug'])) ?>" tabindex="-1" aria-hidden="true">
                                <img src="<?= e(url($postImage)) ?>" alt="" loading="lazy" width="480" height="300">
                            </a>
                            <div class="post-tile-body">
                                <p class="post-meta"><?= e((string) ($post['category_name'] ?: 'News')) ?> · <?= e(format_date((string) $post['published_at'], 'j M Y')) ?></p>
                                <h2><a href="<?= e(url('/blog/' . $post['slug'])) ?>"><?= e((string) $post['title']) ?></a></h2>
                                <p><?= e(excerpt((string) ($post['excerpt'] ?? ''), 140)) ?></p>
                                <a class="link-arrow" href="<?= e(url('/blog/' . $post['slug'])) ?>">Read article <?= icon('arrow-right', 'icon', 16) ?></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?= pagination_links($meta, '/blog') ?>
            <?php endif; ?>
        <?php else: ?>
            <div class="chip-row">
                <a class="chip<?= $eventFilter === 'upcoming' ? ' is-active' : '' ?>" href="<?= e(url('/blog?tab=events')) ?>">Upcoming</a>
                <a class="chip<?= $eventFilter === 'past' ? ' is-active' : '' ?>" href="<?= e(url('/blog?tab=events&when=past')) ?>">Past events</a>
            </div>

            <?php if ($events === []): ?>
                <div class="empty-panel">
                    <?= icon('calendar', 'icon', 34) ?>
                    <h2>No events to show</h2>
                    <p>Check back soon, or follow us on social media for announcements.</p>
                </div>
            <?php else: ?>
                <div class="event-archive">
                    <?php foreach ($events as $event): ?>
                        <?php
                        $eventPhoto = (string) ($event['banner'] ?? '');
                        if ($eventPhoto === '' || !is_file(PUBLIC_PATH . ltrim($eventPhoto, '/'))) {
                            $eventPhoto = photo_for('event', (string) $event['slug']);
                        }
                        ?>
                        <article class="event-archive-item">
                            <img class="event-archive-photo" src="<?= e(url($eventPhoto)) ?>" alt="" loading="lazy" width="320" height="200">
                            <span class="event-date">
                                <span class="event-day"><?= e(format_date((string) $event['start_date'], 'd')) ?></span>
                                <span class="event-month"><?= e(format_date((string) $event['start_date'], 'M')) ?></span>
                            </span>
                            <div>
                                <h2><a href="<?= e(url('/events/' . $event['slug'])) ?>"><?= e((string) $event['title']) ?></a></h2>
                                <p class="muted">
                                    <?= e(format_date((string) $event['start_date'], 'l, j F Y')) ?>
                                    <?php if (!empty($event['start_time'])): ?> · <?= e(format_time((string) $event['start_time'])) ?><?php endif; ?>
                                    <?php if (!empty($event['location'])): ?> · <?= e((string) $event['location']) ?><?php endif; ?>
                                </p>
                                <p><?= e(excerpt((string) ($event['excerpt'] ?? ''), 160)) ?></p>
                                <a class="link-arrow" href="<?= e(url('/events/' . $event['slug'])) ?>">Event details <?= icon('arrow-right', 'icon', 16) ?></a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
                <?= pagination_links($meta, '/blog') ?>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</section>

<?php if ($tab === 'posts' && $upcomingEvents !== []): ?>
    <section class="section section-light">
        <div class="container">
            <div class="section-head">
                <p class="eyebrow">What's on</p>
                <h2 class="section-title">Upcoming events</h2>
            </div>
            <div class="card-grid">
                <?php foreach ($upcomingEvents as $event): ?>
                    <?php
                    $eventPhoto = (string) ($event['banner'] ?? '');
                    if ($eventPhoto === '' || !is_file(PUBLIC_PATH . ltrim($eventPhoto, '/'))) {
                        $eventPhoto = photo_for('event', (string) $event['slug']);
                    }
                    ?>
                    <article class="event-tile">
                        <img class="event-tile-photo" src="<?= e(url($eventPhoto)) ?>" alt="" loading="lazy" width="480" height="300">
                        <span class="event-date">
                            <span class="event-day"><?= e(format_date((string) $event['start_date'], 'd')) ?></span>
                            <span class="event-month"><?= e(format_date((string) $event['start_date'], 'M')) ?></span>
                        </span>
                        <div>
                            <h3><a href="<?= e(url('/events/' . $event['slug'])) ?>"><?= e((string) $event['title']) ?></a></h3>
                            <p class="muted"><?= e((string) ($event['location'] ?? '')) ?></p>
                            <a class="link-arrow" href="<?= e(url('/events/' . $event['slug'])) ?>">Details <?= icon('arrow-right', 'icon', 16) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
<?php endif; ?>
