<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <h2>Inquiries</h2>
        <p><?= (int) $meta['total'] ?> message<?= (int) $meta['total'] === 1 ? '' : 's' ?> · <?= (int) ($counts['_unread'] ?? 0) ?> unread.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('/admin/inquiries/export')) ?>"><?= icon('document', 'icon', 16) ?> Export CSV</a>
</section>

<section class="panel">
    <div class="filter-tabs">
        <a class="filter-tab<?= $filters['status'] === '' ? ' is-active' : '' ?>" href="<?= e(url('/admin/inquiries')) ?>">
            All <span><?= (int) ($counts['_all'] ?? 0) ?></span>
        </a>
        <?php foreach ($statuses as $status): ?>
            <a class="filter-tab<?= $filters['status'] === $status ? ' is-active' : '' ?>" href="<?= e(url('/admin/inquiries?status=' . $status)) ?>">
                <?= e(status_label($status)) ?> <span><?= (int) ($counts[$status] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="inline-search panel-body" method="get" action="<?= e(url('/admin/inquiries')) ?>">
        <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
        <label class="visually-hidden" for="inq-search">Search inquiries</label>
        <input id="inq-search" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Name, email or message…">
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
        <?php if ($filters['q'] !== ''): ?><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/inquiries')) ?>">Clear</a><?php endif; ?>
    </form>

    <?php if ($inquiries === []): ?>
        <div class="empty-state">
            <?= icon('mail', 'icon', 32) ?>
            <h2>No inquiries here</h2>
            <p>Messages from the contact form will appear here.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>From</th><th>Subject</th><th>Status</th><th>Assigned</th><th>Received</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($inquiries as $inquiry): ?>
                        <tr class="<?= (int) $inquiry['is_read'] === 0 ? 'row-unread' : '' ?>">
                            <td>
                                <strong><?= e((string) $inquiry['full_name']) ?><?= (int) $inquiry['is_read'] === 0 ? ' ·' : '' ?></strong>
                                <small><?= e((string) $inquiry['email']) ?></small>
                            </td>
                            <td><?= e(excerpt((string) ($inquiry['subject'] ?: $inquiry['message']), 60)) ?></td>
                            <td><span class="badge badge-<?= e((string) $inquiry['status']) ?>"><?= e(status_label((string) $inquiry['status'])) ?></span></td>
                            <td><?= e((string) ($inquiry['assigned_name'] ?? '—')) ?></td>
                            <td><?= e(format_date((string) $inquiry['created_at'], 'j M Y')) ?></td>
                            <td class="table-actions"><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/inquiries/' . (int) $inquiry['id'])) ?>">Open</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="muted">Showing <?= (int) $meta['from'] ?>–<?= (int) $meta['to'] ?> of <?= (int) $meta['total'] ?></span>
            <?= pagination_links($meta, '/admin/inquiries') ?>
        </div>
    <?php endif; ?>
</section>
