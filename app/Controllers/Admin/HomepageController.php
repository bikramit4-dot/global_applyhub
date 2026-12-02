<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Upload;
use ApplyHub\Core\View;

/**
 * Homepage builder: every section's text, images, buttons and visibility.
 */
final class HomepageController
{
    public function index(): void
    {
        View::render('admin.homepage.index', [
            'pageTitle' => 'Homepage',
            'admin' => Auth::user(),
            'sections' => Database::select('SELECT * FROM homepage_sections ORDER BY sort_order, id'),
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function edit(array $params): void
    {
        $section = Database::first('SELECT * FROM homepage_sections WHERE id = :id', ['id' => (int) ($params['id'] ?? 0)]);
        if ($section === null) {
            http_response_code(404);
            View::render('admin.not-found', ['pageTitle' => 'Not found', 'admin' => Auth::user()], 'admin.layout');
            return;
        }

        View::render('admin.homepage.edit', [
            'pageTitle' => 'Edit section: ' . ($section['title'] ?? $section['section_key']),
            'admin' => Auth::user(),
            'section' => $section,
        ], 'admin.layout');
    }

    /** @param array<string,string> $params */
    public function update(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $section = Database::first('SELECT * FROM homepage_sections WHERE id = :id', ['id' => $id]);
        if ($section === null) {
            redirect('/admin/homepage');
        }

        $data = [
            'title' => trim((string) ($_POST['title'] ?? '')),
            'subtitle' => trim((string) ($_POST['subtitle'] ?? '')),
            'description' => trim((string) ($_POST['description'] ?? '')),
            'overlay_opacity' => max(0, min(100, (int) ($_POST['overlay_opacity'] ?? 55))),
            'text_alignment' => in_array($_POST['text_alignment'] ?? '', ['left', 'center', 'right'], true) ? (string) $_POST['text_alignment'] : 'center',
            'button_text' => trim((string) ($_POST['button_text'] ?? '')),
            'button_url' => trim((string) ($_POST['button_url'] ?? '')),
            'button2_text' => trim((string) ($_POST['button2_text'] ?? '')),
            'button2_url' => trim((string) ($_POST['button2_url'] ?? '')),
            'button3_text' => trim((string) ($_POST['button3_text'] ?? '')),
            'button3_url' => trim((string) ($_POST['button3_url'] ?? '')),
            'item_limit' => max(0, (int) ($_POST['item_limit'] ?? 0)),
            'sort_order' => (int) ($_POST['sort_order'] ?? 0),
            'is_enabled' => isset($_POST['is_enabled']) ? 1 : 0,
        ];

        foreach (['image', 'background_image'] as $imageField) {
            $existing = (string) ($_POST['_existing_' . $imageField] ?? ($section[$imageField] ?? ''));
            $file = $_FILES[$imageField] ?? null;

            if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $result = Upload::image($file, 'homepage');
                if ($result['ok']) {
                    $data[$imageField] = (string) $result['path'];
                    if ($existing !== '') {
                        Upload::deletePublic($existing);
                    }
                } else {
                    flash('error', ucfirst(str_replace('_', ' ', $imageField)) . ': ' . ($result['error'] ?? 'Upload failed.'));
                    $data[$imageField] = $existing;
                }
            } else {
                $data[$imageField] = $existing;
            }
        }

        $sets = [];
        foreach (array_keys($data) as $column) {
            $sets[] = "`{$column}` = :{$column}";
        }
        $data['id'] = $id;

        Database::execute('UPDATE homepage_sections SET ' . implode(', ', $sets) . ' WHERE id = :id', $data);

        Auth::log('updated', 'Updated homepage section: ' . ($data['title'] ?: (string) $section['section_key']), 'homepage_sections', $id);
        flash('success', 'Homepage section updated.');
        redirect('/admin/homepage');
    }
}
