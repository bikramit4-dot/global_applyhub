<?php

declare(strict_types=1);

/**
 * @var array<string,mixed> $resource
 * @var string $slug
 * @var array<int,array<string,mixed>> $rows
 * @var array<string,array<string,string>> $lookups
 * @var array<string,mixed> $meta
 * @var string $search
 */
$listColumns = (array) ($resource['list'] ?? []);
$canCreate = true;
?>
<section class="page-head">
    <div>
        <h2><?= e((string) $resource['label']) ?></h2>
        <p><?= (int) $meta['total'] ?> <?= (int) $meta['total'] === 1 ? 'entry' : 'entries' ?><?= $search !== '' ? ' matching “' . e($search) . '”' : '' ?>.</p>
    </div>
    <div class="head-actions">
        <form class="inline-search" method="get" action="<?= e(url('/admin/' . $slug)) ?>">
            <label class="visually-hidden" for="resource-search">Search</label>
            <input id="resource-search" type="search" name="q" value="<?= e($search) ?>" placeholder="Search…">
            <button class="btn btn-outline btn-sm" type="submit"><?= icon('search', 'icon', 16) ?> Search</button>
        </form>
        <a class="btn btn-primary" href="<?= e(url('/admin/' . $slug . '/create')) ?>"><?= icon('sparkle', 'icon', 16) ?> New <?= e((string) $resource['singular']) ?></a>
    </div>
</section>

<section class="panel">
    <?php if ($rows === []): ?>
        <div class="empty-state">
            <?= icon('document', 'icon', 32) ?>
            <h2>No entries yet</h2>
            <p>Create your first <?= e(strtolower((string) $resource['singular'])) ?> to see it on the website.</p>
            <a class="btn btn-primary" href="<?= e(url('/admin/' . $slug . '/create')) ?>">Add <?= e((string) $resource['singular']) ?></a>
        </div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                    <tr>
                        <?php foreach ($listColumns as $column): ?>
                            <th><?= e((string) $column['label']) ?></th>
                        <?php endforeach; ?>
                        <th class="table-actions-head">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <tr>
                            <?php foreach ($listColumns as $column): ?>
                                <?php
                                $key = (string) $column['key'];
                                $type = (string) ($column['type'] ?? 'text');
                                $value = $row[$key] ?? '';
                                ?>
                                <td>
                                    <?php if ($type === 'primary'): ?>
                                        <strong><?= e((string) ($value ?: '—')) ?></strong>
                                        <?php if (!empty($column['sub'])): ?>
                                            <small><?= e(excerpt((string) ($row[(string) $column['sub']] ?? ''), 70)) ?></small>
                                        <?php endif; ?>
                                    <?php elseif ($type === 'bool'): ?>
                                        <span class="badge <?= (int) $value === 1 ? 'badge-yes' : 'badge-no' ?>"><?= (int) $value === 1 ? 'Yes' : 'No' ?></span>
                                    <?php elseif ($type === 'status'): ?>
                                        <span class="badge badge-<?= e((string) $value) ?>"><?= e(status_label((string) $value)) ?></span>
                                    <?php elseif ($type === 'lookup'): ?>
                                        <?= e($lookups[$key][(string) $value] ?? '—') ?>
                                    <?php elseif ($type === 'date'): ?>
                                        <?= e(format_date((string) $value, 'j M Y')) ?: '—' ?>
                                    <?php else: ?>
                                        <?= e(excerpt((string) $value, 60)) ?>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                            <td class="table-actions">
                                <a class="btn btn-outline btn-sm" href="<?= e(url('/admin/' . $slug . '/' . (int) $row['id'] . '/edit')) ?>">Edit</a>
                                <form method="post" action="<?= e(url('/admin/' . $slug . '/' . (int) $row['id'] . '/delete')) ?>"
                                      onsubmit="return confirm('Delete this entry? This cannot be undone.');">
                                    <?= csrf_field() ?>
                                    <button class="btn btn-danger btn-sm" type="submit">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="table-foot">
            <span class="muted">Showing <?= (int) $meta['from'] ?>–<?= (int) $meta['to'] ?> of <?= (int) $meta['total'] ?></span>
            <?= pagination_links($meta, '/admin/' . $slug) ?>
        </div>
    <?php endif; ?>
</section>
