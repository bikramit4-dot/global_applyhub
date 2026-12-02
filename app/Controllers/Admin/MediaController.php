<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Upload;
use ApplyHub\Core\View;

/**
 * Media library: upload images once, then reuse their URLs anywhere.
 */
final class MediaController
{
    public function index(): void
    {
        $perPage = 24;
        $total = (int) Database::scalar('SELECT COUNT(*) FROM media');
        $meta = paginate($total, $perPage);

        View::render('admin.media.index', [
            'pageTitle' => 'Media Library',
            'admin' => Auth::user(),
            'media' => Database::select(
                'SELECT * FROM media ORDER BY id DESC LIMIT ' . $meta['perPage'] . ' OFFSET ' . $meta['offset']
            ),
            'meta' => $meta,
        ], 'admin.layout');
    }

    public function upload(): void
    {
        $files = $_FILES['files'] ?? null;
        if (!is_array($files) || !isset($files['name'])) {
            flash('error', 'Choose at least one image to upload.');
            redirect('/admin/media');
        }

        $names = is_array($files['name']) ? $files['name'] : [$files['name']];
        $uploaded = 0;

        foreach ($names as $index => $name) {
            $file = [
                'name' => (string) $name,
                'type' => (string) (is_array($files['type']) ? ($files['type'][$index] ?? '') : $files['type']),
                'tmp_name' => (string) (is_array($files['tmp_name']) ? ($files['tmp_name'][$index] ?? '') : $files['tmp_name']),
                'error' => (int) (is_array($files['error']) ? ($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) : $files['error']),
                'size' => (int) (is_array($files['size']) ? ($files['size'][$index] ?? 0) : $files['size']),
            ];

            if ($file['error'] === UPLOAD_ERR_NO_FILE) {
                continue;
            }

            $result = Upload::image($file, 'media');
            if (!$result['ok']) {
                flash('error', ($file['name'] !== '' ? $file['name'] . ': ' : '') . ($result['error'] ?? 'Upload failed.'));
                continue;
            }

            Database::insert(
                'INSERT INTO media (filename, original_name, path, mime_type, size_bytes, width, height, alt_text, folder, uploaded_by)
                 VALUES (:filename, :original, :path, :mime, :size, :width, :height, :alt, :folder, :admin)',
                [
                    'filename' => (string) $result['filename'],
                    'original' => mb_substr((string) $file['name'], 0, 255),
                    'path' => (string) $result['path'],
                    'mime' => (string) $result['mime'],
                    'size' => (int) $result['size'],
                    'width' => $result['width'] ?? null,
                    'height' => $result['height'] ?? null,
                    'alt' => trim((string) ($_POST['alt_text'] ?? '')),
                    'folder' => 'media',
                    'admin' => Auth::id(),
                ]
            );
            $uploaded++;
        }

        if ($uploaded > 0) {
            Auth::log('created', 'Uploaded ' . $uploaded . ' media file(s)', 'media');
            flash('success', $uploaded . ' image' . ($uploaded === 1 ? '' : 's') . ' uploaded.');
        }

        redirect('/admin/media');
    }

    /** @param array<string,string> $params */
    public function delete(array $params): void
    {
        $id = (int) ($params['id'] ?? 0);
        $item = Database::first('SELECT * FROM media WHERE id = :id', ['id' => $id]);

        if ($item !== null) {
            Upload::deletePublic((string) $item['path']);
            Database::execute('DELETE FROM media WHERE id = :id', ['id' => $id]);
            Auth::log('deleted', 'Deleted media: ' . (string) $item['filename'], 'media', $id);
            flash('success', 'Image deleted.');
        }

        redirect('/admin/media');
    }
}
