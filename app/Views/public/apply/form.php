<?php

declare(strict_types=1);

use ApplyHub\Core\Setting;

$errors = $errors ?? [];
$countries = $countries ?? [];

$value = static fn (string $key): string => (string) old($key, '');
?>
<section class="page-hero">
    <div class="container">
        <?= \ApplyHub\Core\View::capture('public.partials.breadcrumbs', ['breadcrumbs' => [['label' => 'Home', 'url' => '/'], ['label' => 'Apply Now', 'url' => null]]]) ?>
        <h1>Apply Now</h1>
        <p class="page-hero-lead">Start your study-abroad application. It takes about 10 minutes.</p>
    </div>
</section>

<section class="section">
    <div class="container narrow">
        <?php if (!empty($reference)): ?>
            <div class="apply-success">
                <span class="success-icon"><?= icon('check', 'icon', 32) ?></span>
                <h2>Application received</h2>
                <p>Thank you. Your application has been submitted successfully.</p>
                <p class="reference-box">
                    <span>Your reference number</span>
                    <strong><?= e($reference) ?></strong>
                </p>
                <p class="muted">Keep this reference for future correspondence. A counsellor will review your details and contact you using the email or phone number you provided. If you do not hear from us within three working days, please call <?= e((string) Setting::get('phone', '')) ?>.</p>
                <div class="status-actions">
                    <a class="btn btn-primary" href="<?= e(url('/')) ?>">Back to home</a>
                    <a class="btn btn-outline" href="<?= e(url('/services')) ?>">Explore services</a>
                </div>
            </div>
        <?php else: ?>
            <div class="apply-intro">
                <p><?= e(excerpt((string) ($page['subtitle'] ?? ''), 220, 'Tell us about yourself and your study plans. Fields marked * are required.')) ?></p>
                <p class="muted">Applying does not commit you to anything. It helps us understand your profile so a counsellor can give useful, honest advice.</p>
            </div>

            <?php if ($errors !== []): ?>
                <div class="alert alert-error" role="alert">
                    <p><strong>Please fix the following:</strong></p>
                    <ul>
                        <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form class="apply-form" id="application-form" method="post" action="<?= e(url('/apply')) ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <?= honeypot_field() ?>

                <div class="steps-indicator" aria-hidden="true">
                    <span class="step-dot is-active" data-dot="1">1</span>
                    <span class="step-dot" data-dot="2">2</span>
                    <span class="step-dot" data-dot="3">3</span>
                    <span class="step-dot" data-dot="4">4</span>
                </div>

                <fieldset class="form-step" data-step="1">
                    <legend>Personal details</legend>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-first">First name <span aria-hidden="true">*</span></label>
                            <input id="a-first" name="first_name" type="text" required maxlength="100" value="<?= e($value('first_name')) ?>" autocomplete="given-name">
                        </div>
                        <div class="field">
                            <label for="a-last">Last name <span aria-hidden="true">*</span></label>
                            <input id="a-last" name="last_name" type="text" required maxlength="100" value="<?= e($value('last_name')) ?>" autocomplete="family-name">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-email">Email <span aria-hidden="true">*</span></label>
                            <input id="a-email" name="email" type="email" required maxlength="190" value="<?= e($value('email')) ?>" autocomplete="email">
                        </div>
                        <div class="field">
                            <label for="a-phone">Phone <span aria-hidden="true">*</span></label>
                            <input id="a-phone" name="phone" type="tel" required maxlength="40" value="<?= e($value('phone')) ?>" autocomplete="tel">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-dob">Date of birth</label>
                            <input id="a-dob" name="date_of_birth" type="date" value="<?= e($value('date_of_birth')) ?>">
                        </div>
                        <div class="field">
                            <label for="a-gender">Gender</label>
                            <select id="a-gender" name="gender">
                                <option value="">Prefer not to say</option>
                                <?php foreach (['male' => 'Male', 'female' => 'Female', 'other' => 'Other', 'prefer_not_to_say' => 'Prefer not to say'] as $key => $label): ?>
                                    <option value="<?= e($key) ?>" <?= $value('gender') === $key ? 'selected' : '' ?>><?= e($label) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-nationality">Nationality</label>
                            <input id="a-nationality" name="nationality" type="text" maxlength="80" value="<?= e($value('nationality')) ?>">
                        </div>
                        <div class="field">
                            <label for="a-address">Current address</label>
                            <input id="a-address" name="current_address" type="text" maxlength="255" value="<?= e($value('current_address')) ?>">
                        </div>
                    </div>
                    <div class="step-actions">
                        <button class="btn btn-primary" type="button" data-next>Continue <?= icon('arrow-right', 'icon', 16) ?></button>
                    </div>
                </fieldset>

                <fieldset class="form-step" data-step="2">
                    <legend>Academic background</legend>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-qualification">Highest qualification</label>
                            <input id="a-qualification" name="highest_qualification" type="text" maxlength="120" value="<?= e($value('highest_qualification')) ?>" placeholder="e.g. Bachelor of Business Studies">
                        </div>
                        <div class="field">
                            <label for="a-institution">Institution name</label>
                            <input id="a-institution" name="institution_name" type="text" maxlength="190" value="<?= e($value('institution_name')) ?>">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-grad-year">Graduation year</label>
                            <input id="a-grad-year" name="graduation_year" type="number" min="1970" max="2100" value="<?= e($value('graduation_year')) ?>">
                        </div>
                        <div class="field">
                            <label for="a-score">Academic score / GPA</label>
                            <input id="a-score" name="academic_score" type="text" maxlength="40" value="<?= e($value('academic_score')) ?>" placeholder="e.g. 3.4 GPA or 72%">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-english-test">English test</label>
                            <select id="a-english-test" name="english_test">
                                <option value="">Not taken yet</option>
                                <?php foreach (['IELTS', 'PTE Academic', 'TOEFL iBT', 'Duolingo English Test', 'Other', 'Exempt'] as $test): ?>
                                    <option value="<?= e($test) ?>" <?= $value('english_test') === $test ? 'selected' : '' ?>><?= e($test) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="a-english-score">English score</label>
                            <input id="a-english-score" name="english_score" type="text" maxlength="40" value="<?= e($value('english_score')) ?>" placeholder="e.g. 6.5 overall">
                        </div>
                    </div>
                    <div class="step-actions">
                        <button class="btn btn-outline" type="button" data-prev>Back</button>
                        <button class="btn btn-primary" type="button" data-next>Continue <?= icon('arrow-right', 'icon', 16) ?></button>
                    </div>
                </fieldset>

                <fieldset class="form-step" data-step="3">
                    <legend>Study preferences</legend>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-country">Preferred country</label>
                            <select id="a-country" name="preferred_country_id">
                                <option value="">Not decided yet</option>
                                <?php foreach ($countries as $country): ?>
                                    <option value="<?= (int) $country['id'] ?>" <?= $value('preferred_country_id') === (string) $country['id'] ? 'selected' : '' ?>>
                                        <?= e((string) $country['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="a-level">Preferred study level</label>
                            <select id="a-level" name="preferred_level">
                                <option value="">Not decided yet</option>
                                <?php foreach (['Diploma', 'Bachelor', 'Master', 'PhD', 'Other'] as $level): ?>
                                    <option value="<?= e($level) ?>" <?= $value('preferred_level') === $level ? 'selected' : '' ?>><?= e($level) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-university">Preferred university (optional)</label>
                            <input id="a-university" name="preferred_university" type="text" maxlength="190" value="<?= e($value('preferred_university')) ?>">
                        </div>
                        <div class="field">
                            <label for="a-course">Preferred course</label>
                            <input id="a-course" name="preferred_course" type="text" maxlength="190" value="<?= e($value('preferred_course')) ?>">
                        </div>
                    </div>
                    <div class="field-row">
                        <div class="field">
                            <label for="a-intake">Preferred intake</label>
                            <input id="a-intake" name="preferred_intake" type="text" maxlength="60" value="<?= e($value('preferred_intake')) ?>" placeholder="e.g. September 2027">
                        </div>
                        <div class="field">
                            <label for="a-budget">Estimated annual budget</label>
                            <select id="a-budget" name="estimated_budget">
                                <option value="">Prefer not to say</option>
                                <?php foreach (['Under 10 lakh NPR', '10–20 lakh NPR', '20–30 lakh NPR', '30–50 lakh NPR', 'Over 50 lakh NPR'] as $budget): ?>
                                    <option value="<?= e($budget) ?>" <?= $value('estimated_budget') === $budget ? 'selected' : '' ?>><?= e($budget) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <div class="field">
                        <label for="a-message">Anything else we should know?</label>
                        <textarea id="a-message" name="message" rows="4" maxlength="4000"><?= e($value('message')) ?></textarea>
                    </div>
                    <div class="step-actions">
                        <button class="btn btn-outline" type="button" data-prev>Back</button>
                        <button class="btn btn-primary" type="button" data-next>Continue <?= icon('arrow-right', 'icon', 16) ?></button>
                    </div>
                </fieldset>

                <fieldset class="form-step" data-step="4">
                    <legend>Documents and consent</legend>
                    <div class="field">
                        <label for="a-documents">Supporting documents (optional)</label>
                        <input id="a-documents" name="documents[]" type="file" accept=".pdf,.jpg,.jpeg,.png" multiple>
                        <p class="hint">Attach your passport, academic transcripts or English test results. PDF, JPG or PNG, up to 8 MB each, maximum 4 files. Documents are stored privately and only seen by our admissions team.</p>
                    </div>

                    <div class="consent-box">
                        <label class="checkbox">
                            <input type="checkbox" name="consent" value="1" required <?= $value('consent') === '1' ? 'checked' : '' ?>>
                            <span>I confirm the information above is accurate and agree that Apply Hub Educational Network may contact me about this application. <span aria-hidden="true">*</span></span>
                        </label>
                    </div>

                    <p class="form-note">We use your information only to assess and support your application. We do not sell student data. If you are a minor, please apply with a parent or guardian.</p>

                    <div class="step-actions">
                        <button class="btn btn-outline" type="button" data-prev>Back</button>
                        <button class="btn btn-accent btn-lg" type="submit">Submit application</button>
                    </div>
                </fieldset>
            </form>
        <?php endif; ?>
    </div>
</section>
