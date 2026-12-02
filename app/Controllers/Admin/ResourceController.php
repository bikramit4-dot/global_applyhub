<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Icon;
use ApplyHub\Core\Repository;
use ApplyHub\Core\Upload;
use ApplyHub\Core\Validator;
use ApplyHub\Core\View;

/**
 * Generic admin CRUD controller driven by config/admin/resources.php.
 *
 * Table names, column names and options all come from configuration. Request
 * input only supplies values, which are bound as prepared-statement parameters.
 */
final class ResourceController
{
    /** @var array<string,mixed> */
    private array $config;

    public function __construct(private string $slug)
    {
        $resources = require BASE_PATH . 'config/admin/resources.php';
        if (!isset($resources[$slug])) {
            http_response_code(404);
            View::render('admin.not-found', ['pageTitle' => 'Not found', 'admin' => Auth::user()], 'admin.layout');
            exit;
        }
        $this->config = $resources[$slug];
    }

    public function index(): void
    {
        $table = (string) $this->config['table'];
        $search = trim((string) ($_GET['q'] ?? ''));
        $perPage = (int) config('app.pagination.admin', 20);

        $where = '';
        $params = [];
        $columns = (array) ($this->config['search'] ?? []);
        if ($search !== '' && $columns !== []) {
            $parts = [];
            foreach ($columns as $i => $column) {
                if (!preg_match('/^[a-z_][a-z0-9_]*$/i', (string) $column)) {
                    continue;
                }
                $parts[] = "`{$column}` LIKE :s{$i}";
                $params['s' . $i] = '%' . $search . '%';
            }
            if ($parts !== []) {
                $where = ' WHERE ' . implode(' OR ', $parts);
            }
        }

        $total = (int) Database::scalar("SELECT COUNT(*) FROM `{$table}`{$where}", $params);
        $meta = paginate($total, $perPage);

        $order = $this->safeOrder((string) ($this->config['order'] ?? 'id DESC'));
        $rows = Database::select(
            "SELECT * FROM `{$table}`{$where} ORDER BY {$order} LIMIT {$meta['perPage']} OFFSET {$meta['offset']}",
            $params
        );

        View::render('admin.resource.index', [
            'pageTitle' => (string) $this->config['label'],
            'admin' => Auth::user(),
            'resource' => $this->config,
            'slug' => $this->slug,
            'rows' => $rows,
            'lookups' => $this->lookups($rows),
            'meta' => $meta,
            'search' => $search,
        ], 'admin.layout');
    }

    public function create(): void
    {
        View::render('admin.resource.form', [
            'pageTitle' => 'New ' . $this->config['singular'],
            'admin' => Auth::user(),
            'resource' => $this->config,
            'slug' => $this->slug,
            'record' => $this->defaults(),
            'errors' => form_errors(),
            'isEdit' => false,
            'options' => $this->fieldOptions(),
            'iconNames' => array_keys(Icon::paths()),
        ], 'admin.layout');
    }

    public function store(): void
    {
        [$data, $errors] = $this->collect(null);

        if ($errors !== []) {
            set_errors($errors);
            set_old($_POST);
            redirect('/admin/' . $this->slug . '/create');
        }

        foreach ((array) ($this->config['set_on_create'] ?? []) as $column => $source) {
            if ($source === 'current_admin') {
                $data[$column] = Auth::id();
            }
        }

        $repo = $this->repository();
        $id = $repo->create($data);

        Auth::log('created', 'Created ' . strtolower((string) $this->config['singular']) . ': ' . $this->titleValue($data), $this->slug, $id);
        clear_old();
        flash('success', $this->config['singular'] . ' created.');
        redirect('/admin/' . $this->slug);
    }

    /** @param array<string,string> $params */
    public function edit(array $params): void
    {
        $record = $this->repository()->find((int) ($params['id'] ?? 0));
        if ($record === null) {
            $this->notFound();
            return;
        }

        View::render('admin.resource.form', [
            'pageTitle' => 'Edit ' . $this->config['singular'],
            'admin' => Auth::user(),
            'resource' => $this->config,
            'slug' => $this->slug,
            'record' => $record,
            'errors' => form_errors(),
            'isEdit' => true,
            'options' => $this->fieldOptions(),
            'iconNames' => array_keys(Icon::paths()),
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $existing = $this->repository()->find($id);
        if ($existing === null) {
            $this->notFound();
            return;
        }

        [$data, $errors] = $this->collect($id);

        if ($errors !== []) {
            set_errors($errors);
            set_old($_POST);
            redirect('/admin/' . $this->slug . '/' . $id . '/edit');
        }

        $this->repository()->update($id, $data);

        Auth::log('updated', 'Updated ' . strtolower((string) $this->config['singular']) . ': ' . $this->titleValue($data + $existing), $this->slug, $id);
        clear_old();
        flash('success', $this->config['singular'] . ' updated.');
        redirect('/admin/' . $this->slug);
    }

    /** @param array<string,string> $params */
    public function destroy(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);

        if (!empty($this->config['prevent_delete_self']) && $id === Auth::id()) {
            flash('error', 'You cannot delete your own account.');
            redirect('/admin/' . $this->slug);
        }

        $record = $this->repository()->find($id);
        if ($record !== null) {
            $this->repository()->delete($id);
            Auth::log('deleted', 'Deleted ' . strtolower((string) $this->config['singular']) . ': ' . $this->titleValue($record), $this->slug, $id);
            flash('success', $this->config['singular'] . ' deleted.');
        }

        redirect('/admin/' . $this->slug);
    }

    /**
     * Build the write payload and validation errors.
     *
     * @return array{0:array<string,mixed>,1:array<string,string>}
     */
    private function collect(?int $id): array
    {
        $data = [];
        $errors = [];
        $rules = [];
        $labels = [];

        foreach ($this->fields() as $field) {
            $name = (string) $field['name'];
            $type = (string) ($field['type'] ?? 'text');
            $label = (string) ($field['label'] ?? $name);
            $labels[$name] = $label;

            if ($type === 'toggle') {
                $data[$name] = isset($_POST[$name]) ? 1 : 0;
                continue;
            }

            if ($type === 'password') {
                $password = (string) ($_POST[$name] ?? '');
                if ($password !== '') {
                    if (mb_strlen($password) < (int) config('app.security.password_min_length', 10)) {
                        $errors[$name] = $label . ' must be at least ' . (int) config('app.security.password_min_length', 10) . ' characters.';
                    } else {
                        $data['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
                        $data['must_change_password'] = 1;
                    }
                } elseif ($id === null) {
                    $errors[$name] = $label . ' is required for a new account.';
                }
                continue;
            }

            if ($type === 'image') {
                $existing = (string) ($_POST['_existing_' . $name] ?? ($_POST[$name] ?? ''));
                $file = $_FILES[$name] ?? null;

                if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $result = Upload::image($file, (string) ($field['folder'] ?? 'images'));
                    if (!$result['ok']) {
                        $errors[$name] = $label . ': ' . ($result['error'] ?? 'Upload failed.');
                        $data[$name] = $existing;
                    } else {
                        $data[$name] = (string) $result['path'];
                        if ($existing !== '') {
                            Upload::deletePublic($existing);
                        }
                    }
                } else {
                    $data[$name] = $existing;
                }

                if (!empty($field['required']) && trim((string) $data[$name]) === '') {
                    $errors[$name] = $label . ' is required.';
                }
                continue;
            }

            $value = $_POST[$name] ?? '';
            $value = is_string($value) ? trim($value) : $value;

            if ($type === 'richtext') {
                $value = sanitize_html((string) $value);
            } elseif ($type === 'number') {
                $value = $value === '' ? 0 : (int) $value;
            } elseif ($type === 'datetime-local') {
                $value = $value === '' ? null : str_replace('T', ' ', (string) $value) . (strlen((string) $value) === 16 ? ':00' : '');
            } elseif ($value === '') {
                $value = null;
            }

            if ($type === 'slug' && ($value === null || $value === '') && isset($this->config['slug']['from'])) {
                $source = (string) ($_POST[(string) $this->config['slug']['from']] ?? '');
                $slugTable = (string) ($this->config['slug']['table'] ?? $this->config['table']);
                $value = unique_slug($slugTable, 'slug', $source !== '' ? $source : (string) ($this->config['singular'] ?? 'item'), $id);
            } elseif ($type === 'slug' && is_string($value) && $value !== '') {
                $slugTable = (string) ($this->config['slug']['table'] ?? $this->config['table']);
                $value = unique_slug($slugTable, 'slug', $value, $id);
            }

            $data[$name] = $value;

            if (!empty($field['required'])) {
                $rules[$name][] = 'required';
            }
            if (isset($field['max'])) {
                $rules[$name][] = 'max:' . (int) $field['max'];
            }
            if ($type === 'email') {
                $rules[$name][] = 'email';
            }
            if ($type === 'url') {
                $rules[$name][] = 'url';
            }
            if ($type === 'date' || $type === 'datetime-local') {
                $rules[$name][] = 'sometimes';
            }
        }

        $ruleStrings = [];
        foreach ($rules as $field => $list) {
            $ruleStrings[$field] = implode('|', $list);
        }

        $validator = Validator::make($_POST, $ruleStrings, $labels);
        foreach ($validator->errors() as $field => $message) {
            $errors[$field] = $message;
        }

        return [$data, $errors];
    }

    /** @return array<string,mixed> */
    private function defaults(): array
    {
        $record = [];
        foreach ($this->fields() as $field) {
            $record[(string) $field['name']] = $field['default'] ?? '';
        }
        return $record;
    }

    /** @return array<int,array<string,mixed>> */
    private function fields(): array
    {
        return (array) ($this->config['fields'] ?? []);
    }

    /**
     * Options for select fields, resolved from configuration.
     *
     * @return array<string,array<int|string,string>>
     */
    private function fieldOptions(): array
    {
        $out = [];
        foreach ($this->fields() as $field) {
            if (($field['type'] ?? '') !== 'select') {
                continue;
            }
            $name = (string) $field['name'];
            if (isset($field['options']) && is_array($field['options'])) {
                $out[$name] = $field['options'];
                continue;
            }
            if (isset($field['options_from']) && is_array($field['options_from'])) {
                $source = $field['options_from'];
                $table = (string) ($source['table'] ?? '');
                $valueColumn = (string) ($source['value'] ?? 'id');
                $labelColumn = (string) ($source['label'] ?? 'name');
                if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $table)) {
                    continue;
                }
                $rows = Database::select("SELECT `{$valueColumn}` AS v, `{$labelColumn}` AS l FROM `{$table}` ORDER BY `{$labelColumn}`");
                $options = [];
                foreach ($rows as $row) {
                    $options[(string) $row['v']] = (string) $row['l'];
                }
                $out[$name] = $options;
            }
        }
        return $out;
    }

    /**
     * Resolve display labels for list columns that reference another table.
     *
     * @param array<int,array<string,mixed>> $rows
     * @return array<string,array<string,string>>
     */
    private function lookups(array $rows): array
    {
        $out = [];
        foreach ((array) ($this->config['list'] ?? []) as $column) {
            if (($column['type'] ?? '') !== 'lookup') {
                continue;
            }
            $key = (string) $column['key'];
            $table = (string) ($column['table'] ?? '');
            $labelColumn = (string) ($column['label_column'] ?? 'name');
            if (!preg_match('/^[a-z_][a-z0-9_]*$/i', $table) || !preg_match('/^[a-z_][a-z0-9_]*$/i', $labelColumn)) {
                continue;
            }
            $ids = [];
            foreach ($rows as $row) {
                $value = (int) ($row[$key] ?? 0);
                if ($value > 0) {
                    $ids[$value] = $value;
                }
            }
            if ($ids === []) {
                continue;
            }
            $in = implode(',', array_fill(0, count($ids), '?'));
            $found = Database::select("SELECT id, `{$labelColumn}` AS label FROM `{$table}` WHERE id IN ({$in})", array_values($ids));
            $map = [];
            foreach ($found as $item) {
                $map[(string) $item['id']] = (string) $item['label'];
            }
            $out[$key] = $map;
        }
        return $out;
    }

    private function repository(): Repository
    {
        $columns = [];
        foreach ($this->fields() as $field) {
            if (empty($field['virtual'])) {
                $columns[] = (string) $field['name'];
            }
        }
        // Password changes write password_hash directly.
        if (in_array('password', array_column($this->fields(), 'name'), true)) {
            $columns[] = 'password_hash';
            $columns[] = 'must_change_password';
        }

        return new Repository((string) $this->config['table'], $columns);
    }

    /** @param array<string,mixed> $data */
    private function titleValue(array $data): string
    {
        $key = (string) ($this->config['title'] ?? 'id');
        $value = $data[$key] ?? '';
        return mb_substr(is_string($value) ? $value : '', 0, 120);
    }

    private function safeOrder(string $order): string
    {
        $parts = [];
        foreach (explode(',', $order) as $chunk) {
            if (preg_match('/^\s*([a-z_][a-z0-9_]*)(\s+ASC|\s+DESC)?\s*$/i', $chunk, $m)) {
                $parts[] = '`' . $m[1] . '` ' . (isset($m[2]) && stripos($m[2], 'DESC') !== false ? 'DESC' : 'ASC');
            }
        }
        return $parts === [] ? '`id` DESC' : implode(', ', $parts);
    }

    private function notFound(): void
    {
        http_response_code(404);
        View::render('admin.not-found', ['pageTitle' => 'Not found', 'admin' => Auth::user()], 'admin.layout');
    }
}
