<?php

declare(strict_types=1);

$studentName = trim($application['first_name'] . ' ' . $application['last_name']);
$fields = [
    'Email' => $application['email'],
    'Phone' => $application['phone'],
    'Date of birth' => $application['date_of_birth'] ? format_date((string) $application['date_of_birth'], 'j F Y') : null,
    'Gender' => $application['gender'] ? status_label((string) $application['gender']) : null,
    'Nationality' => $application['nationality'],
    'Address' => $application['current_address'],
    'Highest qualification' => $application['highest_qualification'],
    'Institution' => $application['institution_name'],
    'Graduation year' => $application['graduation_year'],
    'Academic score' => $application['academic_score'],
    'English test' => $application['english_test'],
    'English score' => $application['english_score'],
    'Preferred country' => $application['country_name'],
    'Preferred university' => $application['preferred_university'],
    'Preferred course' => $application['preferred_course'],
    'Preferred level' => $application['preferred_level'],
    'Preferred intake' => $application['preferred_intake'],
    'Estimated budget' => $application['estimated_budget'],
];
?>
<section class="page-head">
    <div>
        <p class="crumb"><a href="<?= e(url('/admin/applications')) ?>">&larr; Applications</a></p>
        <h2><?= e($studentName) ?></h2>
        <p><code><?= e((string) $application['reference']) ?></code> · received <?= e(format_date((string) $application['created_at'], 'j F Y, g:i A')) ?></p>
    </div>
    <span class="badge badge-<?= e((string) $application['status']) ?>"><?= e(status_label((string) $application['status'])) ?></span>
</section>

<div class="detail-grid">
    <div>
        <section class="panel">
            <header class="panel-head"><h3>Student details</h3></header>
            <dl class="detail-list">
                <?php foreach ($fields as $label => $value): ?>
                    <?php if ($value === null || $value === '' || $value === 0) { continue; } ?>
                    <dt><?= e((string) $label) ?></dt>
                    <dd><?= e((string) $value) ?></dd>
                <?php endforeach; ?>
            </dl>
            <?php if (trim((string) ($application['message'] ?? '')) !== ''): ?>
                <div class="panel-body">
                    <h4 class="subhead">Additional information</h4>
                    <p class="preserve-lines"><?= e((string) $application['message']) ?></p>
                </div>
            <?php endif; ?>
        </section>

        <section class="panel">
            <header class="panel-head"><h3>Documents</h3><span class="muted">Private</span></header>
            <?php if ($documents === []): ?>
                <div class="empty-state"><p>No documents were attached to this application.</p></div>
            <?php else: ?>
                <ul class="file-list">
                    <?php foreach ($documents as $document): ?>
                        <li>
                            <span class="file-icon"><?= icon('document', 'icon', 20) ?></span>
                            <div>
                                <strong><?= e((string) $document['original_name']) ?></strong>
                                <small><?= number_format(((int) $document['size_bytes']) / 1024, 0) ?> KB · uploaded <?= e(format_date((string) $document['uploaded_at'], 'j M Y')) ?></small>
                            </div>
                            <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/applications/documents/' . (int) $document['id'] . '/download')) ?>">Download</a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>

        <section class="panel">
            <header class="panel-head"><h3>Status history</h3></header>
            <?php if ($history === []): ?>
                <div class="empty-state"><p>No status changes recorded yet.</p></div>
            <?php else: ?>
                <ol class="timeline">
                    <?php foreach ($history as $entry): ?>
                        <li>
                            <span class="timeline-dot"></span>
                            <div>
                                <strong>
                                    <?= e($entry['from_status'] ? status_label((string) $entry['from_status']) . ' → ' : '') ?>
                                    <?= e(status_label((string) $entry['to_status'])) ?>
                                </strong>
                                <small><?= e(format_date((string) $entry['created_at'], 'j M Y, g:i A')) ?><?= $entry['admin_name'] ? ' · ' . e((string) $entry['admin_name']) : '' ?></small>
                                <?php if (!empty($entry['note'])): ?><p><?= e((string) $entry['note']) ?></p><?php endif; ?>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="panel">
            <header class="panel-head"><h3>Manage application</h3></header>
            <form class="form" method="post" action="<?= e(url('/admin/applications/' . (int) $application['id'])) ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="app-status">Status</label>
                    <select id="app-status" name="status">
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= e($status) ?>" <?= $application['status'] === $status ? 'selected' : '' ?>><?= e(status_label($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="app-note">Note for this status change</label>
                    <input id="app-note" name="status_note" type="text" maxlength="255" placeholder="Optional internal note">
                    <p class="hint">The student is emailed when the status changes.</p>
                </div>

                <div class="field">
                    <label for="app-staff">Assigned counsellor</label>
                    <select id="app-staff" name="assigned_to">
                        <option value="">Unassigned</option>
                        <?php foreach ($staff as $person): ?>
                            <option value="<?= (int) $person['id'] ?>" <?= (int) $application['assigned_to'] === (int) $person['id'] ? 'selected' : '' ?>><?= e((string) $person['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="app-follow">Follow up on</label>
                    <input id="app-follow" name="follow_up_on" type="date" value="<?= e((string) ($application['follow_up_on'] ?? '')) ?>">
                </div>

                <div class="field">
                    <label for="app-notes">Internal notes</label>
                    <textarea id="app-notes" name="internal_notes" rows="5"><?= e((string) ($application['internal_notes'] ?? '')) ?></textarea>
                    <p class="hint">Only visible to staff.</p>
                </div>

                <button class="btn btn-primary btn-block" type="submit">Save changes</button>
            </form>
        </section>

        <section class="panel">
            <header class="panel-head"><h3>Quick actions</h3></header>
            <div class="panel-body">
                <a class="btn btn-outline btn-block" href="mailto:<?= e((string) $application['email']) ?>">Email student</a>
                <a class="btn btn-outline btn-block" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $application['phone']) ?? '') ?>">Call student</a>
                <p class="hint">Submitted from IP <?= e((string) ($application['ip_address'] ?? 'unknown')) ?>.</p>
            </div>
        </section>
    </aside>
</div>
