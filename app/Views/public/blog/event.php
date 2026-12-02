<?php

declare(strict_types=1);

$isOpen = in_array((string) $event['status'], ['upcoming', 'ongoing'], true);
$deadlinePassed = !empty($event['registration_deadline'])
    && strtotime((string) $event['registration_deadline']) < strtotime(date('Y-m-d'));
$canRegister = $isOpen && !$deadlinePassed;
$errors = form_errors();
$eventPhoto = (string) ($event['banner'] ?? '');
if ($eventPhoto === '' || !is_file(PUBLIC_PATH . ltrim($eventPhoto, '/'))) {
    $eventPhoto = photo_for('event', (string) $event['slug']);
}
?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => $breadcrumbs ?? []]) ?>
        <p class="eyebrow eyebrow-light">Event</p>
        <h1><?= e((string) $event['title']) ?></h1>
        <p class="page-hero-lead"><?= e((string) ($event['excerpt'] ?? '')) ?></p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="detail-layout">
            <div class="detail-main">
                <img class="article-image" src="<?= e(url($eventPhoto)) ?>" alt="" loading="lazy">

                <div class="event-facts">
                    <div class="fact-card">
                        <h2>Date</h2>
                        <p><?= e(format_date((string) $event['start_date'], 'l, j F Y')) ?>
                            <?php if (!empty($event['end_date']) && $event['end_date'] !== $event['start_date']): ?>
                                &ndash; <?= e(format_date((string) $event['end_date'], 'l, j F Y')) ?>
                            <?php endif; ?>
                        </p>
                    </div>
                    <?php if (!empty($event['start_time'])): ?>
                        <div class="fact-card">
                            <h2>Time</h2>
                            <p><?= e(format_time((string) $event['start_time'])) ?><?= !empty($event['end_time']) ? ' – ' . e(format_time((string) $event['end_time'])) : '' ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($event['location'])): ?>
                        <div class="fact-card">
                            <h2>Location</h2>
                            <p><?= e((string) $event['location']) ?></p>
                        </div>
                    <?php endif; ?>
                    <?php if (!empty($event['registration_deadline'])): ?>
                        <div class="fact-card">
                            <h2>Registration closes</h2>
                            <p><?= e(format_date((string) $event['registration_deadline'], 'j F Y')) ?></p>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="prose page-block">
                    <?= sanitize_html((string) ($event['description'] ?? '')) ?>
                </div>

                <?php if (!empty($event['meeting_link'])): ?>
                    <p><a class="btn btn-outline" href="<?= e((string) $event['meeting_link']) ?>" target="_blank" rel="noopener">Join online</a></p>
                <?php endif; ?>
            </div>

            <aside class="detail-side">
                <div class="side-card">
                    <h2>Register</h2>

                    <?php if ($registered): ?>
                        <div class="alert alert-success">Your registration has been received. We will confirm by email.</div>
                    <?php endif; ?>

                    <?php if (!$canRegister): ?>
                        <p class="muted">
                            <?= $isOpen ? 'Registration for this event has closed.' : 'This event has finished. Contact us to hear about future sessions.' ?>
                        </p>
                        <a class="btn btn-outline btn-block" href="<?= e(url('/contact')) ?>">Contact us</a>
                    <?php else: ?>
                        <p class="muted">Reserve a place — we will email confirmation details.</p>

                        <?php if ($errors !== []): ?>
                            <div class="alert alert-error">
                                <ul>
                                    <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endif; ?>

                        <form class="form" method="post" action="<?= e(url('/events/' . $event['slug'] . '/register')) ?>">
                            <?= csrf_field() ?>
                            <?= honeypot_field() ?>
                            <div class="field">
                                <label for="reg-name">Full name</label>
                                <input id="reg-name" name="full_name" type="text" required maxlength="120" value="<?= e(old('full_name')) ?>">
                            </div>
                            <div class="field">
                                <label for="reg-email">Email</label>
                                <input id="reg-email" name="email" type="email" required maxlength="190" value="<?= e(old('email')) ?>">
                            </div>
                            <div class="field">
                                <label for="reg-phone">Phone (optional)</label>
                                <input id="reg-phone" name="phone" type="tel" maxlength="40" value="<?= e(old('phone')) ?>">
                            </div>
                            <div class="field">
                                <label for="reg-message">Anything we should know? (optional)</label>
                                <textarea id="reg-message" name="message" rows="3" maxlength="1000"><?= e(old('message')) ?></textarea>
                            </div>
                            <button class="btn btn-accent btn-block" type="submit">Request a place</button>
                        </form>
                    <?php endif; ?>
                </div>
            </aside>
        </div>
    </div>
</section>
