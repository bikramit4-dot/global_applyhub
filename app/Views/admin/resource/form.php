<?php

declare(strict_types=1);

/**
 * @var array<string,mixed> $resource
 * @var string $slug
 * @var array<string,mixed> $record
 * @var array<string,string> $errors
 * @var bool $isEdit
 * @var array<string,array<int|string,string>> $options
 * @var array<int,string> $iconNames
 */
$fields = (array) ($resource['fields'] ?? []);
$value = static function (string $name, mixed $default = '') use ($record): mixed {
    $old = old($name, null);
    if ($old !== null) {
        return $old;
    }
    return $record[$name] ?? $default;
};
$wideTypes = ['textarea', 'richtext', 'lines', 'image'];
$action = $isEdit
    ? url('/admin/' . $slug . '/' . (int) $record['id'])
    : url('/admin/' . $slug);
?>
<section class="page-head">
    <div>
        <p class="crumb"><a href="<?= e(url('/admin/' . $slug)) ?>">&larr; <?= e((string) $resource['label']) ?></a></p>
        <h2><?= $isEdit ? 'Edit' : 'New' ?> <?= e((string) $resource['singular']) ?></h2>
    </div>
    <a class="btn btn-outline" href="<?= e(url('/admin/' . $slug)) ?>">Cancel</a>
</section>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger" role="alert">
        <strong>Please fix the following:</strong>
        <ul>
            <?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form class="panel form-grid" method="post" action="<?= e($action) ?>" enctype="multipart/form-data">
    <?= csrf_field() ?>

    <?php foreach ($fields as $field): ?>
        <?php
        $name = (string) $field['name'];
        $type = (string) ($field['type'] ?? 'text');
        $id = 'f-' . $name;
        $current = $value($name, $field['default'] ?? '');
        $help = (string) ($field['help'] ?? '');
        $invalid = isset($errors[$name]);
        $wide = in_array($type, $wideTypes, true);
        ?>
        <div class="field<?= $wide ? ' field-wide' : '' ?><?= $invalid ? ' has-error' : '' ?>">
            <label for="<?= e($id) ?>"><?= e((string) $field['label']) ?><?= !empty($field['required']) ? ' <span class="req">*</span>' : '' ?></label>

            <?php if ($type === 'textarea' || $type === 'richtext' || $type === 'lines'): ?>
                <textarea id="<?= e($id) ?>" name="<?= e($name) ?>" rows="<?= $type === 'richtext' ? 10 : ($type === 'lines' ? 5 : 4) ?>"
                    <?= !empty($field['required']) ? 'required' : '' ?>
                    <?= isset($field['max']) ? 'maxlength="' . (int) $field['max'] . '"' : '' ?>><?= e((string) $current) ?></textarea>
                <?php if ($type === 'richtext'): ?>
                    <p class="hint">Basic HTML is allowed (headings, lists, links, bold). Scripts and unsafe tags are removed automatically.</p>
                <?php endif; ?>

            <?php elseif ($type === 'select'): ?>
                <select id="<?= e($id) ?>" name="<?= e($name) ?>" <?= !empty($field['required']) ? 'required' : '' ?>>
                    <?php if (isset($field['empty']) || empty($field['required'])): ?>
                        <option value=""><?= e((string) ($field['empty'] ?? '— None —')) ?></option>
                    <?php endif; ?>
                    <?php foreach (($options[$name] ?? []) as $optionValue => $optionLabel): ?>
                        <option value="<?= e((string) $optionValue) ?>" <?= (string) $current === (string) $optionValue ? 'selected' : '' ?>>
                            <?= e((string) $optionLabel) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

            <?php elseif ($type === 'toggle'): ?>
                <label class="checkbox">
                    <input type="checkbox" id="<?= e($id) ?>" name="<?= e($name) ?>" value="1" <?= (int) $current === 1 ? 'checked' : '' ?>>
                    <span>Enabled</span>
                </label>

            <?php elseif ($type === 'image'): ?>
                <?php $existingImage = (string) ($record[$name] ?? ''); ?>
                <input type="hidden" name="_existing_<?= e($name) ?>" value="<?= e($existingImage) ?>">
                <?php if ($existingImage !== ''): ?>
                    <div class="image-preview">
                        <img src="<?= e(url($existingImage)) ?>" alt="">
                        <span class="muted">Current image. Choose a new file to replace it.</span>
                    </div>
                <?php endif; ?>
                <input type="file" id="<?= e($id) ?>" name="<?= e($name) ?>" accept="image/jpeg,image/png,image/gif,image/webp">
                <p class="hint">JPG, PNG, GIF or WebP. Maximum <?= e(\ApplyHub\Core\Upload::iniMaxLabel()) ?>.</p>

            <?php elseif ($type === 'icon'): ?>
                <div class="icon-field">
                    <span class="icon-preview"><?= icon((string) ($current ?: 'sparkle'), 'icon', 22) ?></span>
                    <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="text" value="<?= e((string) $current) ?>" list="icon-names" maxlength="60">
                </div>
                <datalist id="icon-names">
                    <?php foreach ($iconNames as $iconName): ?><option value="<?= e($iconName) ?>"></option><?php endforeach; ?>
                </datalist>
                <p class="hint">Icon name from the built-in set, e.g. compass, globe, document, award, passport.</p>

            <?php elseif ($type === 'password'): ?>
                <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="password" autocomplete="new-password"
                    <?= !$isEdit && !empty($field['required']) ? 'required' : '' ?> placeholder="<?= $isEdit ? 'Leave blank to keep current password' : 'At least 10 characters' ?>">

            <?php elseif ($type === 'slug'): ?>
                <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="text" value="<?= e((string) $current) ?>" maxlength="190" placeholder="auto-generated">
                <p class="hint">Leave blank to create it automatically from the title.</p>

            <?php elseif ($type === 'datetime-local'): ?>
                <?php $dtValue = $current !== '' && $current !== null ? str_replace(' ', 'T', substr((string) $current, 0, 16)) : ''; ?>
                <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="datetime-local" value="<?= e($dtValue) ?>">

            <?php else: ?>
                <?php
                $inputType = match ($type) {
                    'email' => 'email',
                    'url' => 'url',
                    'number' => 'number',
                    'date' => 'date',
                    'time' => 'time',
                    default => 'text',
                };
                ?>
                <input id="<?= e($id) ?>" name="<?= e($name) ?>" type="<?= e($inputType) ?>"
                       value="<?= e((string) $current) ?>"
                       <?= isset($field['max']) ? 'maxlength="' . (int) $field['max'] . '"' : '' ?>
                       <?= !empty($field['required']) ? 'required' : '' ?>>
            <?php endif; ?>

            <?php if ($help !== ''): ?>
                <p class="hint"><?= e($help) ?></p>
            <?php endif; ?>
            <?php if ($invalid): ?>
                <p class="field-error"><?= e($errors[$name]) ?></p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <div class="form-actions field-wide">
        <button class="btn btn-primary" type="submit"><?= $isEdit ? 'Save changes' : 'Create ' . e((string) $resource['singular']) ?></button>
        <a class="btn btn-outline" href="<?= e(url('/admin/' . $slug)) ?>">Cancel</a>
    </div>
</form>
