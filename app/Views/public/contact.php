<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;

$errors = $errors ?? [];
$mapEmbed = trim((string) Setting::get('map_embed', ''));
?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => [['label' => 'Home', 'url' => '/'], ['label' => 'Contact', 'url' => null]]]) ?>
        <h1>Contact Us</h1>
        <p class="page-hero-lead">Talk to a counsellor about your study plans, or send us a message and we will reply.</p>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="contact-grid">
            <div class="contact-info">
                <h2>Visit or call us</h2>
                <ul class="contact-list">
                    <?php if (trim((string) Setting::get('address', '')) !== ''): ?>
                        <li>
                            <span class="contact-icon"><?= icon('map-pin', 'icon', 20) ?></span>
                            <div><strong>Office</strong><p><?= nl2br(e((string) Setting::get('address'))) ?></p></div>
                        </li>
                    <?php endif; ?>
                    <?php if (trim((string) Setting::get('phone', '')) !== ''): ?>
                        <li>
                            <span class="contact-icon"><?= icon('phone', 'icon', 20) ?></span>
                            <div>
                                <strong>Phone</strong>
                                <p><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) Setting::get('phone')) ?? '') ?>"><?= e((string) Setting::get('phone')) ?></a></p>
                                <?php if (trim((string) Setting::get('phone_secondary', '')) !== ''): ?>
                                    <p><a href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) Setting::get('phone_secondary')) ?? '') ?>"><?= e((string) Setting::get('phone_secondary')) ?></a></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endif; ?>
                    <?php if (trim((string) Setting::get('email', '')) !== ''): ?>
                        <li>
                            <span class="contact-icon"><?= icon('mail', 'icon', 20) ?></span>
                            <div>
                                <strong>Email</strong>
                                <p><a href="mailto:<?= e((string) Setting::get('email')) ?>"><?= e((string) Setting::get('email')) ?></a></p>
                                <?php if (trim((string) Setting::get('email_alt', '')) !== ''): ?>
                                    <p><a href="mailto:<?= e((string) Setting::get('email_alt')) ?>"><?= e((string) Setting::get('email_alt')) ?></a></p>
                                <?php endif; ?>
                            </div>
                        </li>
                    <?php endif; ?>
                    <?php if (trim((string) Setting::get('office_hours', '')) !== ''): ?>
                        <li>
                            <span class="contact-icon"><?= icon('clock', 'icon', 20) ?></span>
                            <div><strong>Office hours</strong><p><?= e((string) Setting::get('office_hours')) ?></p></div>
                        </li>
                    <?php endif; ?>
                    <?php if (trim((string) Setting::get('whatsapp', '')) !== ''): ?>
                        <li>
                            <span class="contact-icon"><?= icon('phone', 'icon', 20) ?></span>
                            <div><strong>WhatsApp</strong><p><a href="https://wa.me/<?= e(preg_replace('/[^0-9]/', '', (string) Setting::get('whatsapp')) ?? '') ?>" target="_blank" rel="noopener"><?= e((string) Setting::get('whatsapp')) ?></a></p></div>
                        </li>
                    <?php endif; ?>
                </ul>

                <?php if ($mapEmbed !== '' && str_starts_with($mapEmbed, 'https://')): ?>
                    <div class="map-embed">
                        <iframe src="<?= e($mapEmbed) ?>" title="Office location" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    </div>
                <?php endif; ?>
            </div>

            <div class="contact-form-wrap" id="inquiry">
                <h2>Send an inquiry</h2>

                <?php if ($submitted): ?>
                    <div class="alert alert-success" role="status">
                        Thank you — your message has been received. A counsellor will reply during office hours.
                    </div>
                <?php endif; ?>

                <?php if ($errors !== []): ?>
                    <div class="alert alert-error" role="alert">
                        <ul>
                            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form class="form" method="post" action="<?= e(url('/contact')) ?>">
                    <?= csrf_field() ?>
                    <?= honeypot_field() ?>

                    <div class="field-row">
                        <div class="field">
                            <label for="c-name">Full name <span aria-hidden="true">*</span></label>
                            <input id="c-name" name="full_name" type="text" required maxlength="120" value="<?= e(old('full_name')) ?>" <?= isset($errors['full_name']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                        <div class="field">
                            <label for="c-email">Email <span aria-hidden="true">*</span></label>
                            <input id="c-email" name="email" type="email" required maxlength="190" value="<?= e(old('email')) ?>" <?= isset($errors['email']) ? 'aria-invalid="true"' : '' ?>>
                        </div>
                    </div>

                    <div class="field-row">
                        <div class="field">
                            <label for="c-phone">Phone</label>
                            <input id="c-phone" name="phone" type="tel" maxlength="40" value="<?= e(old('phone')) ?>">
                        </div>
                        <div class="field">
                            <label for="c-subject">Subject</label>
                            <input id="c-subject" name="subject" type="text" maxlength="190" value="<?= e(old('subject')) ?>">
                        </div>
                    </div>

                    <div class="field">
                        <label for="c-message">Message <span aria-hidden="true">*</span></label>
                        <textarea id="c-message" name="message" rows="6" required maxlength="4000" <?= isset($errors['message']) ? 'aria-invalid="true"' : '' ?>><?= e(old('message')) ?></textarea>
                        <p class="hint">Tell us your current qualification, the country or course you are considering, and any questions you have.</p>
                    </div>

                    <button class="btn btn-accent btn-lg" type="submit">Send message</button>
                    <p class="form-note">We use your details only to answer your inquiry. See our contact details above if you prefer to call.</p>
                </form>
            </div>
        </div>
    </div>
</section>
