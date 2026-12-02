<?php

declare(strict_types=1);

$parents = array_values(array_filter($items, static fn (array $i): bool => $i['parent_id'] === null));
$children = array_values(array_filter($items, static fn (array $i): bool => $i['parent_id'] !== null));
?>
<section class="page-head">
    <div>
        <h2>Navigation &amp; Footer</h2>
        <p>Control the header menu, the highlighted Apply Now button and every footer link.</p>
    </div>
</section>

<section class="panel">
    <header class="panel-head">
        <h3>Header navigation</h3>
        <span class="muted"><?= count($parents) ?> top-level items</span>
    </header>

    <form method="post" action="<?= e(url('/admin/navigation')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_nav">

        <div class="table-wrap">
            <table class="table table-inputs">
                <thead>
                    <tr>
                        <th>Label</th>
                        <th>Link</th>
                        <th>Opens</th>
                        <th>Order</th>
                        <th>CTA</th>
                        <th>Visible</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($parents as $item): ?>
                        <tr>
                            <td><input type="text" name="items[<?= (int) $item['id'] ?>][label]" value="<?= e((string) $item['label']) ?>" maxlength="80" required></td>
                            <td><input type="text" name="items[<?= (int) $item['id'] ?>][url]" value="<?= e((string) $item['url']) ?>" maxlength="255" required></td>
                            <td>
                                <select name="items[<?= (int) $item['id'] ?>][target]">
                                    <option value="self" <?= $item['target'] === 'self' ? 'selected' : '' ?>>Same tab</option>
                                    <option value="blank" <?= $item['target'] === 'blank' ? 'selected' : '' ?>>New tab</option>
                                </select>
                            </td>
                            <td><input class="input-narrow" type="number" name="items[<?= (int) $item['id'] ?>][sort_order]" value="<?= (int) $item['sort_order'] ?>"></td>
                            <td><input type="checkbox" name="items[<?= (int) $item['id'] ?>][is_cta]" value="1" <?= (int) $item['is_cta'] === 1 ? 'checked' : '' ?> aria-label="Highlighted button"></td>
                            <td><input type="checkbox" name="items[<?= (int) $item['id'] ?>][is_enabled]" value="1" <?= (int) $item['is_enabled'] === 1 ? 'checked' : '' ?> aria-label="Visible"></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="panel-body">
            <button class="btn btn-primary" type="submit">Save navigation</button>
            <p class="hint">Exactly one item should be marked as the CTA; it renders as the highlighted Apply Now button.</p>
        </div>
    </form>
</section>

<?php if ($children !== []): ?>
    <section class="panel">
        <header class="panel-head"><h3>Sub-menu items</h3></header>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Label</th><th>Link</th><th>Parent</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($children as $child): ?>
                        <tr>
                            <td><?= e((string) $child['label']) ?></td>
                            <td><code><?= e((string) $child['url']) ?></code></td>
                            <td><?= (int) $child['parent_id'] ?></td>
                            <td>
                                <form method="post" action="<?= e(url('/admin/navigation')) ?>" onsubmit="return confirm('Remove this sub-menu item?');">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="delete_nav">
                                    <input type="hidden" name="id" value="<?= (int) $child['id'] ?>">
                                    <button class="btn btn-danger btn-sm" type="submit">Remove</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
<?php endif; ?>

<section class="panel">
    <header class="panel-head"><h3>Add a menu item</h3></header>
    <form class="form-inline panel-body" method="post" action="<?= e(url('/admin/navigation')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="add_nav">
        <div class="field">
            <label for="nav-label">Label</label>
            <input id="nav-label" name="label" type="text" maxlength="80" required placeholder="e.g. Universities">
        </div>
        <div class="field">
            <label for="nav-url">Link</label>
            <input id="nav-url" name="url" type="text" maxlength="255" required placeholder="/universities">
        </div>
        <div class="field">
            <label for="nav-target">Opens</label>
            <select id="nav-target" name="target">
                <option value="self">Same tab</option>
                <option value="blank">New tab</option>
            </select>
        </div>
        <button class="btn btn-outline" type="submit">Add item</button>
    </form>
    <div class="panel-body">
        <p class="hint">The public header is built from these rows. Adding a Universities link here is all it takes to show it in the menu.</p>
    </div>
</section>

<section class="panel">
    <header class="panel-head"><h3>Footer columns</h3></header>

    <form method="post" action="<?= e(url('/admin/navigation')) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="update_columns">

        <div class="table-wrap">
            <table class="table table-inputs">
                <thead><tr><th>Column title</th><th>Order</th><th>Visible</th></tr></thead>
                <tbody>
                    <?php foreach ($columns as $column): ?>
                        <tr>
                            <td><input type="text" name="columns[<?= (int) $column['id'] ?>][title]" value="<?= e((string) $column['title']) ?>" maxlength="80" required></td>
                            <td><input class="input-narrow" type="number" name="columns[<?= (int) $column['id'] ?>][sort_order]" value="<?= (int) $column['sort_order'] ?>"></td>
                            <td><input type="checkbox" name="columns[<?= (int) $column['id'] ?>][is_enabled]" value="1" <?= (int) $column['is_enabled'] === 1 ? 'checked' : '' ?>></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <?php foreach ($columns as $column): ?>
            <?php if ($column['links'] === []) { continue; } ?>
            <div class="panel-body">
                <h4 class="subhead"><?= e((string) $column['title']) ?> links</h4>
                <div class="table-wrap">
                    <table class="table table-inputs">
                        <thead><tr><th>Label</th><th>Link</th><th>Opens</th><th>Order</th><th>Visible</th><th></th></tr></thead>
                        <tbody>
                            <?php foreach ($column['links'] as $link): ?>
                                <tr>
                                    <td><input type="text" name="links[<?= (int) $link['id'] ?>][label]" value="<?= e((string) $link['label']) ?>" maxlength="80" required></td>
                                    <td><input type="text" name="links[<?= (int) $link['id'] ?>][url]" value="<?= e((string) $link['url']) ?>" maxlength="255" required></td>
                                    <td>
                                        <select name="links[<?= (int) $link['id'] ?>][target]">
                                            <option value="self" <?= $link['target'] === 'self' ? 'selected' : '' ?>>Same tab</option>
                                            <option value="blank" <?= $link['target'] === 'blank' ? 'selected' : '' ?>>New tab</option>
                                        </select>
                                    </td>
                                    <td><input class="input-narrow" type="number" name="links[<?= (int) $link['id'] ?>][sort_order]" value="<?= (int) $link['sort_order'] ?>"></td>
                                    <td><input type="checkbox" name="links[<?= (int) $link['id'] ?>][is_enabled]" value="1" <?= (int) $link['is_enabled'] === 1 ? 'checked' : '' ?>></td>
                                    <td>
                                        <button class="btn btn-danger btn-sm" type="submit" form="delete-link-<?= (int) $link['id'] ?>">Remove</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="panel-body">
            <button class="btn btn-primary" type="submit">Save footer</button>
        </div>
    </form>

    <?php foreach ($columns as $column): ?>
        <?php foreach ($column['links'] as $link): ?>
            <form id="delete-link-<?= (int) $link['id'] ?>" method="post" action="<?= e(url('/admin/navigation')) ?>" hidden>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_link">
                <input type="hidden" name="id" value="<?= (int) $link['id'] ?>">
            </form>
        <?php endforeach; ?>
    <?php endforeach; ?>
</section>

<div class="panel-grid">
    <section class="panel">
        <header class="panel-head"><h3>Add a footer link</h3></header>
        <form class="form panel-body" method="post" action="<?= e(url('/admin/navigation')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_link">
            <div class="field">
                <label for="link-column">Column</label>
                <select id="link-column" name="column_id" required>
                    <?php foreach ($columns as $column): ?>
                        <option value="<?= (int) $column['id'] ?>"><?= e((string) $column['title']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="link-label">Label</label>
                <input id="link-label" name="label" type="text" maxlength="80" required>
            </div>
            <div class="field">
                <label for="link-url">Link</label>
                <input id="link-url" name="url" type="text" maxlength="255" required placeholder="/faq">
            </div>
            <button class="btn btn-outline" type="submit">Add link</button>
        </form>
    </section>

    <section class="panel">
        <header class="panel-head"><h3>Add a footer column</h3></header>
        <form class="form panel-body" method="post" action="<?= e(url('/admin/navigation')) ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="add_column">
            <div class="field">
                <label for="column-title">Column title</label>
                <input id="column-title" name="title" type="text" maxlength="80" required>
            </div>
            <button class="btn btn-outline" type="submit">Add column</button>
        </form>

        <?php if ($columns !== []): ?>
            <form class="panel-body" method="post" action="<?= e(url('/admin/navigation')) ?>" onsubmit="return confirm('Remove this footer column and all its links?');">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="delete_column">
                <div class="field">
                    <label for="del-column">Remove a column</label>
                    <select id="del-column" name="id" required>
                        <?php foreach ($columns as $column): ?>
                            <option value="<?= (int) $column['id'] ?>"><?= e((string) $column['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button class="btn btn-danger btn-sm" type="submit">Remove column</button>
            </form>
        <?php endif; ?>
    </section>
</div>
