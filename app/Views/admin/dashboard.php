<?php

declare(strict_types=1);

$cards = [
    ['label' => 'Total applications', 'value' => $stats['applications'], 'meta' => $stats['new_applications'] . ' new', 'icon' => 'document', 'tone' => 'navy'],
    ['label' => 'Pending review', 'value' => $stats['pending_applications'], 'meta' => 'Under review or awaiting documents', 'icon' => 'clock', 'tone' => 'amber'],
    ['label' => 'Offers received', 'value' => $stats['offer_applications'], 'meta' => 'Ready for next steps', 'icon' => 'award', 'tone' => 'green'],
    ['label' => 'Inquiries', 'value' => $stats['inquiries'], 'meta' => $stats['new_inquiries'] . ' unread', 'icon' => 'mail', 'tone' => 'blue'],
];

$contentCards = [
    ['label' => 'Universities', 'value' => $stats['universities'], 'icon' => 'building'],
    ['label' => 'Destinations', 'value' => $stats['countries'], 'icon' => 'globe'],
    ['label' => 'Services', 'value' => $stats['services'], 'icon' => 'compass'],
    ['label' => 'Blog posts', 'value' => $stats['posts'], 'icon' => 'document'],
    ['label' => 'Upcoming events', 'value' => $stats['events'], 'icon' => 'calendar'],
    ['label' => 'Testimonials', 'value' => $stats['testimonials'], 'icon' => 'quote'],
];
?>
<section class="page-head">
    <div>
        <h2>Overview</h2>
        <p>Live figures from your database. Everything here updates as students apply.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('/admin/applications')) ?>">Manage applications</a>
</section>

<div class="stat-grid">
    <?php foreach ($cards as $card): ?>
        <article class="stat-card stat-<?= e($card['tone']) ?>">
            <span class="stat-icon"><?= icon((string) $card['icon'], 'icon', 22) ?></span>
            <p class="stat-label"><?= e((string) $card['label']) ?></p>
            <p class="stat-value"><?= e((string) $card['value']) ?></p>
            <p class="stat-meta"><?= e((string) $card['meta']) ?></p>
        </article>
    <?php endforeach; ?>
</div>

<div class="panel-grid">
    <section class="panel">
        <header class="panel-head">
            <h3>Recent applications</h3>
            <a class="link-arrow" href="<?= e(url('/admin/applications')) ?>">View all</a>
        </header>

        <?php if ($recentApplications === []): ?>
            <div class="empty-state">
                <?= icon('document', 'icon', 32) ?>
                <p>No applications yet. They will appear here as soon as a student submits the Apply Now form.</p>
            </div>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Student</th>
                            <th>Status</th>
                            <th>Received</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentApplications as $application): ?>
                            <tr>
                                <td><code><?= e((string) $application['reference']) ?></code></td>
                                <td>
                                    <strong><?= e($application['first_name'] . ' ' . $application['last_name']) ?></strong>
                                    <small><?= e((string) $application['email']) ?></small>
                                </td>
                                <td><span class="badge badge-<?= e((string) $application['status']) ?>"><?= e(status_label((string) $application['status'])) ?></span></td>
                                <td><?= e(format_date((string) $application['created_at'], 'j M Y')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="panel">
        <header class="panel-head">
            <h3>Upcoming events</h3>
            <a class="link-arrow" href="<?= e(url('/admin/events')) ?>">View all</a>
        </header>

        <?php if ($upcomingEvents === []): ?>
            <div class="empty-state">
                <?= icon('calendar', 'icon', 32) ?>
                <p>No upcoming events. Add one from the Events module.</p>
            </div>
        <?php else: ?>
            <ul class="event-list">
                <?php foreach ($upcomingEvents as $event): ?>
                    <li>
                        <span class="event-date-sm"><?= e(format_date((string) $event['start_date'], 'd M')) ?></span>
                        <div>
                            <strong><?= e((string) $event['title']) ?></strong>
                            <small><?= e((string) ($event['location'] ?? '')) ?></small>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <header class="panel-head">
            <h3>Recent inquiries</h3>
            <a class="link-arrow" href="<?= e(url('/admin/inquiries')) ?>">View all</a>
        </header>

        <?php if ($recentInquiries === []): ?>
            <div class="empty-state">
                <?= icon('mail', 'icon', 32) ?>
                <p>No inquiries yet. The contact form will fill this list.</p>
            </div>
        <?php else: ?>
            <ul class="inquiry-list">
                <?php foreach ($recentInquiries as $inquiry): ?>
                    <li>
                        <strong><?= e((string) $inquiry['full_name']) ?></strong>
                        <small><?= e((string) ($inquiry['subject'] ?: 'General inquiry')) ?> · <?= e(format_date((string) $inquiry['created_at'], 'j M')) ?></small>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="panel">
        <header class="panel-head">
            <h3>Website content</h3>
        </header>
        <div class="mini-grid">
            <?php foreach ($contentCards as $card): ?>
                <div class="mini-stat">
                    <span class="mini-icon"><?= icon((string) $card['icon'], 'icon', 18) ?></span>
                    <span class="mini-value"><?= e((string) $card['value']) ?></span>
                    <span class="mini-label"><?= e((string) $card['label']) ?></span>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<section class="panel">
    <header class="panel-head">
        <h3>Setup checklist</h3>
    </header>
    <ol class="checklist">
        <li class="done">Database imported and administrator created</li>
        <li class="done">Public website reading content from the database</li>
        <li>Add your logo and favicon in Website Settings</li>
        <li>Replace the sample universities with verified institutions</li>
        <li>Add real team profiles and the director's message</li>
        <li>Configure SMTP so application notifications are emailed</li>
        <li>Change the default admin password</li>
    </ol>
</section>
