<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <p class="crumb"><a href="<?= e(url('/admin/inquiries')) ?>">&larr; Inquiries</a></p>
        <h2><?= e((string) $inquiry['full_name']) ?></h2>
        <p><?= e((string) ($inquiry['subject'] ?: 'General inquiry')) ?> · <?= e(format_date((string) $inquiry['created_at'], 'j F Y, g:i A')) ?></p>
    </div>
    <span class="badge badge-<?= e((string) $inquiry['status']) ?>"><?= e(status_label((string) $inquiry['status'])) ?></span>
</section>

<div class="detail-grid">
    <div>
        <section class="panel">
            <header class="panel-head"><h3>Message</h3></header>
            <div class="panel-body">
                <dl class="detail-list">
                    <dt>Email</dt><dd><a href="mailto:<?= e((string) $inquiry['email']) ?>"><?= e((string) $inquiry['email']) ?></a></dd>
                    <?php if (!empty($inquiry['phone'])): ?><dt>Phone</dt><dd><?= e((string) $inquiry['phone']) ?></dd><?php endif; ?>
                    <dt>Source</dt><dd><?= e(status_label((string) $inquiry['source'])) ?></dd>
                    <dt>Received</dt><dd><?= e(format_date((string) $inquiry['created_at'], 'j F Y, g:i A')) ?></dd>
                </dl>
                <div class="message-box"><?= nl2br(e((string) $inquiry['message'])) ?></div>
            </div>
        </section>

        <section class="panel">
            <header class="panel-head"><h3>Internal notes</h3></header>
            <?php if ($notes === []): ?>
                <div class="empty-state"><p>No notes yet. Add one below after contacting the student.</p></div>
            <?php else: ?>
                <ol class="timeline">
                    <?php foreach ($notes as $note): ?>
                        <li>
                            <span class="timeline-dot"></span>
                            <div>
                                <strong><?= e((string) ($note['admin_name'] ?? 'Staff')) ?></strong>
                                <small><?= e(format_date((string) $note['created_at'], 'j M Y, g:i A')) ?></small>
                                <p><?= nl2br(e((string) $note['note'])) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </section>
    </div>

    <aside>
        <section class="panel">
            <header class="panel-head"><h3>Manage inquiry</h3></header>
            <form class="form" method="post" action="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'])) ?>">
                <?= csrf_field() ?>

                <div class="field">
                    <label for="inq-status">Status</label>
                    <select id="inq-status" name="status">
                        <?php foreach ($statuses as $status): ?>
                            <option value="<?= e($status) ?>" <?= $inquiry['status'] === $status ? 'selected' : '' ?>><?= e(status_label($status)) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="inq-staff">Assigned to</label>
                    <select id="inq-staff" name="assigned_to">
                        <option value="">Unassigned</option>
                        <?php foreach ($staff as $person): ?>
                            <option value="<?= (int) $person['id'] ?>" <?= (int) $inquiry['assigned_to'] === (int) $person['id'] ? 'selected' : '' ?>><?= e((string) $person['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="field">
                    <label for="inq-follow">Follow up on</label>
                    <input id="inq-follow" name="follow_up_on" type="date" value="<?= e((string) ($inquiry['follow_up_on'] ?? '')) ?>">
                </div>

                <div class="field">
                    <label for="inq-note">Add a note</label>
                    <textarea id="inq-note" name="note" rows="4" placeholder="What happened when you contacted them?"></textarea>
                    <p class="hint">Notes are private and visible to staff only.</p>
                </div>

                <button class="btn btn-primary btn-block" type="submit">Save changes</button>
            </form>
        </section>

        <section class="panel">
            <div class="panel-body">
                <a class="btn btn-outline btn-block" href="mailto:<?= e((string) $inquiry['email']) ?>">Reply by email</a>
                <?php if (!empty($inquiry['phone'])): ?>
                    <a class="btn btn-outline btn-block" href="tel:<?= e(preg_replace('/[^0-9+]/', '', (string) $inquiry['phone']) ?? '') ?>">Call</a>
                <?php endif; ?>
            </div>
        </section>
    </aside>
</div>
