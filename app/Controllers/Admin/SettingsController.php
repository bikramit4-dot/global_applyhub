<?php

declare(strict_types=1);

namespace ApplyHub\Controllers\Admin;

use ApplyHub\Core\Auth;
use ApplyHub\Core\Database;
use ApplyHub\Core\Mailer;
use ApplyHub\Core\Setting;
use ApplyHub\Core\Upload;
use ApplyHub\Core\View;

/**
 * Website settings, grouped by the setting_group column.
 */
final class SettingsController
{
    public function index(): void
    {
        View::render('admin.settings.index', [
            'pageTitle' => 'Website Settings',
            'admin' => Auth::user(),
            'groups' => Setting::grouped(),
            'mailStatus' => $_SESSION['_mail_status'] ?? null,
        ], 'admin.layout');
        unset($_SESSION['_mail_status']);
    }

    public function update(): void
    {
        $groups = (array) ($_POST['_groups'] ?? []);
        $submitted = (array) ($_POST['settings'] ?? []);

        $rows = Database::select('SELECT setting_key, input_type, setting_group FROM website_settings');
        $uploadFailed = false;

        // Unchecked toggles are not posted, so reset every toggle in the
        // submitted groups before applying the checked ones.
        foreach ($rows as $row) {
            if ($row['input_type'] === 'toggle' && in_array($row['setting_group'], $groups, true)) {
                Setting::set((string) $row['setting_key'], '0');
            }
        }

        foreach ($rows as $row) {
            $key = (string) $row['setting_key'];

            if ($row['input_type'] === 'image') {
                $files = $_FILES['setting_files'] ?? [];
                $file = null;
                if (is_array($files) && isset($files['name']) && is_array($files['name']) && array_key_exists($key, $files['name'])) {
                    $file = [
                        'name' => $files['name'][$key] ?? '',
                        'type' => $files['type'][$key] ?? '',
                        'tmp_name' => $files['tmp_name'][$key] ?? '',
                        'error' => $files['error'][$key] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $files['size'][$key] ?? 0,
                    ];
                }
                if (is_array($file) && (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $result = Upload::image([
                        'name' => $file['name'] ?? '',
                        'type' => $file['type'] ?? '',
                        'tmp_name' => $file['tmp_name'] ?? '',
                        'error' => $file['error'] ?? UPLOAD_ERR_NO_FILE,
                        'size' => $file['size'] ?? 0,
                    ], 'settings');
                    if ($result['ok']) {
                        $savedPath = (string) $result['path'];
                        if ($key === 'company_logo') {
                            Upload::trimTransparentPng($savedPath);
                            $faviconPath = Upload::faviconFromLogo($savedPath);
                            if ($faviconPath !== null) {
                                Setting::set('favicon', $faviconPath);
                            }
                        } elseif ($key === 'favicon') {
                            $faviconPath = Upload::faviconFromLogo($savedPath);
                            if ($faviconPath !== null) {
                                Upload::deletePublic($savedPath);
                                $savedPath = $faviconPath;
                            }
                        }
                        $previous = (string) Setting::get($key, '');
                        if ($previous !== '') {
                            Upload::deletePublic($previous);
                        }
                        Setting::set($key, $savedPath);
                    } else {
                        $uploadFailed = true;
                        flash('error', ucfirst(str_replace('_', ' ', $key)) . ': ' . ($result['error'] ?? 'Upload failed.'));
                    }
                }
                continue;
            }

            if (!array_key_exists($key, $submitted)) {
                // A checkbox that was not ticked is handled above.
                if ($row['input_type'] === 'toggle') {
                    continue;
                }
                continue;
            }

            $value = $submitted[$key];
            if (!is_string($value)) {
                continue;
            }

            // Never overwrite a stored SMTP password with an empty value.
            if ($key === 'smtp_password' && trim($value) === '') {
                continue;
            }

            Setting::set($key, trim($value));
        }

        Setting::flush();
        Auth::log('updated', 'Updated website settings');
        if (!$uploadFailed) {
            flash('success', 'Settings saved.');
        }
        redirect('/admin/settings');
    }

    public function testMail(): void
    {
        $result = Mailer::testConnection();
        $_SESSION['_mail_status'] = $result;
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect('/admin/settings');
    }
}
