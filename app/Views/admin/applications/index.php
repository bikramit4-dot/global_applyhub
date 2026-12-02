<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <h2>Applications</h2>
        <p><?= (int) $meta['total'] ?> application<?= (int) $meta['total'] === 1 ? '' : 's' ?> found. Review documents, update status and contact students.</p>
    </div>
    <div class="head-actions">
        <a class="btn btn-outline" href="<?= e(url('/admin/applications/export')) ?>"><?= icon('document', 'icon', 16) ?> Export CSV</a>
    </div>
</section>

<section class="panel">
    <div class="filter-tabs">
        <a class="filter-tab<?= $filters['status'] === '' ? ' is-active' : '' ?>" href="<?= e(url('/admin/applications')) ?>">
            All <span><?= (int) ($counts['_all'] ?? 0) ?></span>
        </a>
        <?php foreach ($statuses as $status): ?>
            <a class="filter-tab<?= $filters['status'] === $status ? ' is-active' : '' ?>" href="<?= e(url('/admin/applications?status=' . $status)) ?>">
                <?= e(status_label($status)) ?> <span><?= (int) ($counts[$status] ?? 0) ?></span>
            </a>
        <?php endforeach; ?>
    </div>

    <form class="inline-search panel-body" method="get" action="<?= e(url('/admin/applications')) ?>">
        <?php if ($filters['status'] !== ''): ?><input type="hidden" name="status" value="<?= e($filters['status']) ?>"><?php endif; ?>
        <label class="visually-hidden" for="app-search">Search applications</label>
        <input id="app-search" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Reference, name, email or phone…">
        <button class="btn btn-outline btn-sm" type="submit">Search</button>
        <?php if ($filters['q'] !== ''): ?><a class="btn btn-outline btn-sm" href="<?= e(url('/admin/applications')) ?>">Clear</a><?php endif; ?>
    </form>

    <?php if ($applications === []): ?>
        <div class="empty-state">
            <?= icon('document', 'icon', 32) ?>
            <h2>No applications here</h2>
            <p>New applications from the Apply Now form will appear in this list immediately.</p>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr><th>Reference</th><th>Student</th><th>Destination</th><th>Status</th><th>Received</th><th></th></tr>
                </thead>
                <tbody>
                    <?php foreach ($applications as $application): ?>
                        <tr>
                            <td><code><?= e((string) $application['reference']) ?></code></td>
                            <td>
                                <strong><?= e(trim($application['first_name'] . ' ' . $application['last_name'])) ?></strong>
                                <small><?= e((string) $application['email']) ?> · <?= e((string) $application['phone']) ?></small>
                            </td>
                            <td><?= e((string) ($application['country_name'] ?? '—')) ?></td>
                            <td><span class="badge badge-<?= e((string) $application['status']) ?>"><?= e(status_label((string) $application['status'])) ?></span></td>
                            <td><?= e(format_date((string) $application['created_at'], 'j M Y')) ?></td>
                            <td class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/applications/' . (int) $application['id'])) ?>">Open</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="muted">Showing <?= (int) $meta['from'] ?>–<?= (int) $meta['to'] ?> of <?= (int) $meta['total'] ?></span>
            <?= pagination_links($meta, '/admin/applications') ?>
        </div>
    <?php endif; ?>
</section>
