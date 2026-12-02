<?php

declare(strict_types=1);

$hero = $sections['hero'] ?? null;
$intro = $sections['intro'] ?? null;
$whyUs = $sections['why_us'] ?? null;
$servicesSection = $sections['services'] ?? null;
$destinationsSection = $sections['destinations'] ?? null;
$universitiesSection = $sections['universities'] ?? null;
$testimonialsSection = $sections['testimonials'] ?? null;
$cta = $sections['cta'] ?? null;
$latest = $sections['latest'] ?? null;

$heroImage = (string) ($hero['background_image'] ?? '');
$hasHeroImage = $heroImage !== '' && is_file(PUBLIC_PATH . ltrim($heroImage, '/'));
$overlay = max(0, min(90, (int) ($hero['overlay_opacity'] ?? 55)));
$align = (string) ($hero['text_alignment'] ?? 'center');
?>
<?php if ($hero !== null): ?>
<section class="hero hero-<?= e($align) ?><?= $hasHeroImage ? ' hero-with-image' : '' ?>">
    <?php if ($hasHeroImage): ?>
        <div class="hero-media" style="background-image:url('<?= e(url($heroImage)) ?>'); opacity:<?= e((string) ($overlay / 100)) ?>"></div>
    <?php endif; ?>
    <div class="hero-shade" aria-hidden="true"></div>
    <div class="container hero-inner">
        <?php if (trim((string) ($hero['subtitle'] ?? '')) !== ''): ?>
            <p class="hero-eyebrow"><?= e((string) $hero['subtitle']) ?></p>
        <?php endif; ?>
        <h1 class="hero-title"><?= e((string) $hero['title']) ?></h1>
        <?php if (trim((string) ($hero['description'] ?? '')) !== ''): ?>
            <p class="hero-description"><?= nl2br(e((string) $hero['description'])) ?></p>
        <?php endif; ?>
        <div class="hero-actions">
            <?php if (trim((string) ($hero['button_text'] ?? '')) !== ''): ?>
                <a class="btn btn-accent btn-lg" href="<?= e(url((string) $hero['button_url'])) ?>"><?= e((string) $hero['button_text']) ?></a>
            <?php endif; ?>
            <?php if (trim((string) ($hero['button2_text'] ?? '')) !== ''): ?>
                <a class="btn btn-outline-light btn-lg" href="<?= e(url((string) $hero['button2_url'])) ?>"><?= e((string) $hero['button2_text']) ?></a>
            <?php endif; ?>
            <?php if (trim((string) ($hero['button3_text'] ?? '')) !== ''): ?>
                <a class="btn btn-ghost-light btn-lg" href="<?= e(url((string) $hero['button3_url'])) ?>"><?= e((string) $hero['button3_text']) ?></a>
            <?php endif; ?>
        </div>
        <ul class="hero-trust">
            <li><?= icon('shield', 'icon', 18) ?> Honest, student-first advice</li>
            <li><?= icon('globe', 'icon', 18) ?> 6 study destinations</li>
            <li><?= icon('users', 'icon', 18) ?> One counsellor per student</li>
        </ul>
    </div>
</section>
<?php endif; ?>

<?php if ($intro !== null): ?>
<section class="section">
    <div class="container split">
        <div class="split-media">
            <?php $introImage = (string) ($intro['image'] ?? ''); ?>
            <?php if ($introImage === '' || !is_file(PUBLIC_PATH . ltrim($introImage, '/'))): ?>
                <?php $introImage = photo_for('home-intro'); ?>
            <?php endif; ?>
            <?php if ($introImage !== '' && is_file(PUBLIC_PATH . ltrim($introImage, '/'))): ?>
                <img src="<?= e(url($introImage)) ?>" alt="<?= e((string) ($intro['title'] ?? 'About Apply Hub')) ?>" loading="lazy" width="640" height="520">
            <?php else: ?>
                <div class="media-placeholder" aria-hidden="true"><?= icon('globe', 'icon', 64) ?></div>
            <?php endif; ?>
        </div>
        <div class="split-body">
            <?php if (trim((string) ($intro['subtitle'] ?? '')) !== ''): ?>
                <p class="eyebrow"><?= e((string) $intro['subtitle']) ?></p>
            <?php endif; ?>
            <h2 class="section-title"><?= e((string) $intro['title']) ?></h2>
            <div class="prose">
                <?= nl2br(e((string) ($intro['description'] ?? ''))) ?>
            </div>
            <?php if (trim((string) ($intro['button_text'] ?? '')) !== ''): ?>
                <a class="btn btn-primary" href="<?= e(url((string) $intro['button_url'])) ?>"><?= e((string) $intro['button_text']) ?><?= icon('arrow-right', 'icon', 18) ?></a>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($whyUs !== null && $features !== []): ?>
<section class="section section-light">
    <div class="container">
        <header class="section-head">
            <p class="eyebrow">Why students choose us</p>
            <h2 class="section-title"><?= e((string) $whyUs['title']) ?></h2>
            <?php if (trim((string) ($whyUs['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $whyUs['description']) ?></p>
            <?php endif; ?>
        </header>
        <div class="feature-grid">
            <?php foreach ($features as $feature): ?>
                <article class="feature-card">
                    <span class="feature-icon"><?= icon((string) ($feature['icon'] ?: 'sparkle'), 'icon', 26) ?></span>
                    <h3><?= e((string) $feature['title']) ?></h3>
                    <p><?= e((string) $feature['description']) ?></p>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($servicesSection !== null && $services !== []): ?>
<section class="section">
    <div class="container">
        <header class="section-head">
            <p class="eyebrow">What we do</p>
            <h2 class="section-title"><?= e((string) $servicesSection['title']) ?></h2>
            <?php if (trim((string) ($servicesSection['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $servicesSection['description']) ?></p>
            <?php endif; ?>
        </header>
        <div class="card-grid">
            <?php foreach ($services as $service): ?>
                <?php
                $servicePhoto = (string) ($service['image'] ?? '');
                if ($servicePhoto === '' || !is_file(PUBLIC_PATH . ltrim($servicePhoto, '/'))) {
                    $servicePhoto = photo_for('service', (string) $service['slug']);
                }
                ?>
                <article class="service-card">
                    <?php if (is_file(PUBLIC_PATH . ltrim($servicePhoto, '/'))): ?>
                        <div class="service-card-photo"><img src="<?= e(url($servicePhoto)) ?>" alt="" loading="lazy" width="480" height="300"></div>
                    <?php endif; ?>
                    <span class="service-icon"><?= icon((string) ($service['icon'] ?: 'compass'), 'icon', 26) ?></span>
                    <h3><a href="<?= e(url('/services/' . $service['slug'])) ?>"><?= e((string) $service['title']) ?></a></h3>
                    <p><?= e((string) $service['short_description']) ?></p>
                    <a class="link-arrow" href="<?= e(url('/services/' . $service['slug'])) ?>">Learn more<?= icon('arrow-right', 'icon', 16) ?></a>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (trim((string) ($servicesSection['button_text'] ?? '')) !== ''): ?>
            <div class="section-foot">
                <a class="btn btn-outline" href="<?= e(url((string) $servicesSection['button_url'])) ?>"><?= e((string) $servicesSection['button_text']) ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($destinationsSection !== null && $countries !== []): ?>
<section class="section section-light">
    <div class="container">
        <header class="section-head">
            <p class="eyebrow">Study destinations</p>
            <h2 class="section-title"><?= e((string) $destinationsSection['title']) ?></h2>
            <?php if (trim((string) ($destinationsSection['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $destinationsSection['description']) ?></p>
            <?php endif; ?>
        </header>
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
                        <?php if (is_file(PUBLIC_PATH . ltrim($countryImage, '/'))): ?>
                            <img src="<?= e(url($countryImage)) ?>" alt="<?= e((string) $country['name']) ?>" loading="lazy" width="480" height="320">
                        <?php else: ?>
                            <div class="media-placeholder media-placeholder-sm" aria-hidden="true"><?= icon('globe', 'icon', 40) ?></div>
                        <?php endif; ?>
                    </div>
                    <div class="country-body">
                        <h3><a href="<?= e(url('/destinations/' . $country['slug'])) ?>"><?= e((string) $country['name']) ?></a></h3>
                        <p><?= e((string) $country['short_description']) ?></p>
                        <a class="link-arrow" href="<?= e(url('/destinations/' . $country['slug'])) ?>">Explore more<?= icon('arrow-right', 'icon', 16) ?></a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($universitiesSection !== null && $universities !== []): ?>
<section class="section">
    <div class="container">
        <header class="section-head">
            <p class="eyebrow">Universities</p>
            <h2 class="section-title"><?= e((string) $universitiesSection['title']) ?></h2>
            <?php if (trim((string) ($universitiesSection['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $universitiesSection['description']) ?></p>
            <?php endif; ?>
        </header>
        <div class="card-grid">
            <?php foreach ($universities as $university): ?>
                <?php
                $logo = (string) ($university['logo'] ?? '');
                $universityPhoto = (string) ($university['cover_image'] ?? '');
                if ($universityPhoto === '' || !is_file(PUBLIC_PATH . ltrim($universityPhoto, '/'))) {
                    $universityPhoto = photo_for('university', (string) $university['slug']);
                }
                ?>
                <article class="university-card">
                    <?php if (is_file(PUBLIC_PATH . ltrim($universityPhoto, '/'))): ?>
                        <div class="university-cover"><img src="<?= e(url($universityPhoto)) ?>" alt="" loading="lazy" width="480" height="300"></div>
                    <?php endif; ?>
                    <div class="university-head">
                        <span class="university-logo">
                            <?php if ($logo !== '' && is_file(PUBLIC_PATH . ltrim($logo, '/'))): ?>
                                <img src="<?= e(url($logo)) ?>" alt="<?= e((string) $university['name']) ?> logo" loading="lazy" width="64" height="64">
                            <?php else: ?>
                                <?= icon('building', 'icon', 26) ?>
                            <?php endif; ?>
                        </span>
                        <div>
                            <h3><a href="<?= e(url('/universities/' . $university['slug'])) ?>"><?= e((string) $university['name']) ?></a></h3>
                            <p class="muted"><?= e((string) $university['country_name']) ?><?php if (trim((string) $university['city']) !== ''): ?> · <?= e((string) $university['city']) ?><?php endif; ?></p>
                        </div>
                    </div>
                    <?php $levels = csv_to_array($university['study_levels'] ?? ''); ?>
                    <?php if ($levels !== []): ?>
                        <ul class="tag-list">
                            <?php foreach ($levels as $level): ?><li class="tag"><?= e($level) ?></li><?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                    <a class="btn btn-sm btn-outline" href="<?= e(url('/universities/' . $university['slug'])) ?>">View details</a>
                </article>
            <?php endforeach; ?>
        </div>
        <?php if (trim((string) ($universitiesSection['button_text'] ?? '')) !== ''): ?>
            <div class="section-foot">
                <a class="btn btn-outline" href="<?= e(url((string) $universitiesSection['button_url'])) ?>"><?= e((string) $universitiesSection['button_text']) ?></a>
            </div>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($testimonialsSection !== null && $testimonials !== []): ?>
<section class="section section-navy">
    <div class="container">
        <header class="section-head section-head-light">
            <p class="eyebrow">Student stories</p>
            <h2 class="section-title"><?= e((string) $testimonialsSection['title']) ?></h2>
            <?php if (trim((string) ($testimonialsSection['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $testimonialsSection['description']) ?></p>
            <?php endif; ?>
        </header>
        <div class="testimonial-grid">
            <?php foreach ($testimonials as $testimonial): ?>
                <figure class="testimonial-card">
                    <span class="quote-mark"><?= icon('quote', 'icon', 28) ?></span>
                    <blockquote><?= nl2br(e((string) $testimonial['feedback'])) ?></blockquote>
                    <figcaption>
                        <strong><?= e((string) $testimonial['student_name']) ?></strong>
                        <span>
                            <?php
                            $bits = array_filter([
                                (string) ($testimonial['course_name'] ?? ''),
                                (string) ($testimonial['university_name'] ?? ''),
                                (string) ($testimonial['country_name'] ?? ''),
                            ]);
                            echo e(implode(' · ', $bits));
                            ?>
                        </span>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </div>
</section>
<?php endif; ?>

<?php if ($cta !== null): ?>
<section class="cta-band">
    <div class="container cta-inner">
        <div>
            <h2><?= e((string) $cta['title']) ?></h2>
            <?php if (trim((string) ($cta['subtitle'] ?? '')) !== ''): ?>
                <p><?= e((string) $cta['subtitle']) ?></p>
            <?php endif; ?>
        </div>
        <?php if (trim((string) ($cta['button_text'] ?? '')) !== ''): ?>
            <a class="btn btn-accent btn-lg" href="<?= e(url((string) $cta['button_url'])) ?>"><?= e((string) $cta['button_text']) ?></a>
        <?php endif; ?>
    </div>
</section>
<?php endif; ?>

<?php if ($latest !== null && ($posts !== [] || $events !== [])): ?>
<section class="section">
    <div class="container">
        <header class="section-head">
            <p class="eyebrow">News &amp; events</p>
            <h2 class="section-title"><?= e((string) $latest['title']) ?></h2>
            <?php if (trim((string) ($latest['description'] ?? '')) !== ''): ?>
                <p class="section-lead"><?= e((string) $latest['description']) ?></p>
            <?php endif; ?>
        </header>

        <div class="latest-grid">
            <div class="latest-posts">
                <?php foreach ($posts as $post): ?>
                    <?php
                    $postImage = (string) ($post['featured_image'] ?? '');
                    if ($postImage === '' || !is_file(PUBLIC_PATH . ltrim($postImage, '/'))) {
                        $postImage = photo_for('blog', (string) ($post['category_slug'] ?? $post['slug']));
                    }
                    ?>
                    <article class="post-card">
                        <div class="post-media">
                            <?php if (is_file(PUBLIC_PATH . ltrim($postImage, '/'))): ?>
                                <img src="<?= e(url($postImage)) ?>" alt="" loading="lazy" width="360" height="220">
                            <?php else: ?>
                                <div class="media-placeholder media-placeholder-sm" aria-hidden="true"><?= icon('document', 'icon', 34) ?></div>
                            <?php endif; ?>
                        </div>
                        <div class="post-body">
                            <?php if (trim((string) $post['category_name']) !== ''): ?>
                                <p class="post-meta"><?= e((string) $post['category_name']) ?> · <?= e(format_date($post['published_at'], 'j M Y')) ?></p>
                            <?php endif; ?>
                            <h3><a href="<?= e(url('/blog/' . $post['slug'])) ?>"><?= e((string) $post['title']) ?></a></h3>
                            <p><?= e(excerpt((string) $post['excerpt'], 110)) ?></p>
                            <a class="link-arrow" href="<?= e(url('/blog/' . $post['slug'])) ?>">Read article<?= icon('arrow-right', 'icon', 16) ?></a>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>

            <?php if ($events !== []): ?>
                <aside class="event-panel">
                    <h3 class="event-panel-title">Upcoming events</h3>
                    <?php foreach ($events as $event): ?>
                        <?php
                        $eventPhoto = (string) ($event['banner'] ?? '');
                        if ($eventPhoto === '' || !is_file(PUBLIC_PATH . ltrim($eventPhoto, '/'))) {
                            $eventPhoto = photo_for('event', (string) $event['slug']);
                        }
                        ?>
                        <article class="event-card">
                            <div class="event-date">
                                <span class="event-day"><?= e(format_date($event['start_date'], 'd')) ?></span>
                                <span class="event-month"><?= e(format_date($event['start_date'], 'M')) ?></span>
                            </div>
                            <img class="event-card-photo" src="<?= e(url($eventPhoto)) ?>" alt="" loading="lazy" width="120" height="84">
                            <div>
                                <h4><a href="<?= e(url('/events/' . $event['slug'])) ?>"><?= e((string) $event['title']) ?></a></h4>
                                <p class="muted"><?= e(format_time($event['start_time'])) ?><?php if (trim((string) $event['location']) !== ''): ?> · <?= e((string) $event['location']) ?><?php endif; ?></p>
                            </div>
                        </article>
                    <?php endforeach; ?>
                    <a class="link-arrow" href="<?= e(url('/blog')) ?>">All events<?= icon('arrow-right', 'icon', 16) ?></a>
                </aside>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php endif; ?>
