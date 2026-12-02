<?php

declare(strict_types=1);

?>
<section class="page-head">
    <div>
        <h2>Activity Logs</h2>
        <p>Every sign-in and content change is recorded here. Read-only.</p>
    </div>
</section>

<section class="panel">
    <div class="filter-tabs">
        <a class="filter-tab<?= $activeAction === '' ? ' is-active' : '' ?>" href="<?= e(url('/admin/activity')) ?>">All actions</a>
        <?php foreach ($actions as $action): ?>
            <a class="filter-tab<?= $activeAction === $action ? ' is-active' : '' ?>" href="<?= e(url('/admin/activity?action=' . urlencode($action))) ?>"><?= e(status_label($action)) ?></a>
        <?php endforeach; ?>
    </div>

    <?php if ($logs === []): ?>
        <div class="empty-state"><p>No activity recorded yet.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>When</th><th>Who</th><th>Action</th><th>Details</th><th>IP</th></tr></thead>
                <tbody>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= e(format_date((string) $log['created_at'], 'j M Y, g:i A')) ?></td>
                            <td><?= e((string) ($log['admin_name'] ?? 'System')) ?></td>
                            <td><span class="badge"><?= e(status_label((string) $log['action'])) ?></span></td>
                            <td><?= e((string) ($log['description'] ?? '')) ?></td>
                            <td><small><?= e((string) ($log['ip_address'] ?? '')) ?></small></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="muted">Showing <?= (int) $meta['from'] ?>–<?= (int) $meta['to'] ?> of <?= (int) $meta['total'] ?></span>
            <?= pagination_links($meta, '/admin/activity') ?>
        </div>
    <?php endif; ?>
</section>
