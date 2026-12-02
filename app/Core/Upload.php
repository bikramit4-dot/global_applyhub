<?php

declare(strict_types=1);

namespace ApplyHub\Core;

/**
 * Secure file upload handling.
 *
 * Public images go to public/uploads/images (or media/).
 * Student documents go to storage/private/applications, which is outside the
 * document root and only reachable through an authorised admin controller.
 */
final class Upload
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/gif' => 'gif',
        'image/webp' => 'webp',
    ];

    private const DOCUMENT_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    /**
     * Upload a public image.
     *
     * @param array<string,mixed>|null $file $_FILES entry
     * @return array{ok:bool,error?:string,path?:string,filename?:string,mime?:string,size?:int,width?:int,height?:int}
     */
    public static function image(?array $file, string $folder = 'images', int $maxBytes = 5_242_880): array
    {
        $result = self::store($file, PUBLIC_PATH . 'uploads/' . $folder, '/uploads/' . $folder, self::IMAGE_MIMES, $maxBytes);
        if (!$result['ok']) {
            return $result;
        }

        $absolute = PUBLIC_PATH . 'uploads/' . $folder . '/' . $result['filename'];
        $size = @getimagesize($absolute);
        if ($size === false) {
            @unlink($absolute);
            return ['ok' => false, 'error' => 'That file is not a readable image.'];
        }

        $result['width'] = (int) $size[0];
        $result['height'] = (int) $size[1];

        return $result;
    }

    /**
     * Upload a private student document (PDF or image).
     *
     * @param array<string,mixed>|null $file $_FILES entry
     * @return array{ok:bool,error?:string,path?:string,filename?:string,mime?:string,size?:int}
     */
    public static function document(?array $file, string $subfolder = 'applications', int $maxBytes = 8_388_608): array
    {
        $subfolder = preg_replace('/[^a-z0-9_-]/', '', strtolower($subfolder)) ?: 'applications';
        $dir = STORAGE_PATH . 'private/' . $subfolder;

        return self::store($file, $dir, null, self::DOCUMENT_MIMES, $maxBytes);
    }

    /**
     * @param array<string,mixed>|null $file
     * @param array<string,string> $allowedMimes mime => extension
     * @return array{ok:bool,error?:string,path?:string,filename?:string,mime?:string,size?:int}
     */
    private static function store(?array $file, string $targetDir, ?string $urlPrefix, array $allowedMimes, int $maxBytes): array
    {
        if ($file === null || !isset($file['error'])) {
            return ['ok' => false, 'error' => 'No file was uploaded.'];
        }

        $error = (int) $file['error'];
        if ($error === UPLOAD_ERR_NO_FILE) {
            return ['ok' => false, 'error' => 'No file was uploaded.'];
        }
        if ($error !== UPLOAD_ERR_OK) {
            $message = match ($error) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'The file is larger than the server allows.',
                UPLOAD_ERR_PARTIAL => 'The upload did not finish. Please try again.',
                UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE => 'The server could not store the file. Please contact support.',
                default => 'The file could not be uploaded.',
            };
            return ['ok' => false, 'error' => $message];
        }

        if (!is_uploaded_file((string) $file['tmp_name'])) {
            return ['ok' => false, 'error' => 'Invalid upload.'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0) {
            return ['ok' => false, 'error' => 'The file is empty.'];
        }
        if ($size > $maxBytes) {
            $mb = number_format($maxBytes / 1048576, 1);
            return ['ok' => false, 'error' => "The file is too large. The maximum is {$mb} MB."];
        }

        // Trust the file contents, not the browser-supplied type.
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo !== false) {
                $mime = finfo_file($finfo, (string) $file['tmp_name']) ?: null;
                // On PHP 8.5 the finfo resource is freed automatically.
                if (PHP_VERSION_ID < 80500) {
                    finfo_close($finfo);
                }
            }
        }
        if ($mime === null) {
            $mime = (string) ($file['type'] ?? '');
        }

        if (!isset($allowedMimes[$mime])) {
            $accepted = implode(', ', array_unique(array_values($allowedMimes)));
            return ['ok' => false, 'error' => 'That file type is not allowed. Accepted types: ' . $accepted . '.'];
        }

        if (!is_dir($targetDir) && !@mkdir($targetDir, 0775, true) && !is_dir($targetDir)) {
            return ['ok' => false, 'error' => 'The upload folder could not be created. Check folder permissions.'];
        }

        $extension = $allowedMimes[$mime];
        $filename = date('Ymd') . '-' . bin2hex(random_bytes(8)) . '.' . $extension;
        $destination = rtrim($targetDir, '/') . '/' . $filename;

        if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
            return ['ok' => false, 'error' => 'The file could not be saved. Check folder permissions.'];
        }

        @chmod($destination, 0644);

        return [
            'ok' => true,
            'path' => $urlPrefix !== null ? rtrim($urlPrefix, '/') . '/' . $filename : $filename,
            'filename' => $filename,
            'mime' => $mime,
            'size' => $size,
        ];
    }

    /**
     * Delete a public upload by its stored URL path (e.g. /uploads/images/x.jpg).
     */
    public static function deletePublic(?string $path): bool
    {
        if ($path === null || $path === '' || !str_starts_with($path, '/uploads/')) {
            return false;
        }
        $absolute = PUBLIC_PATH . ltrim($path, '/');
        return is_file($absolute) && @unlink($absolute);
    }

    /** Trim transparent margins from a PNG brand logo without changing its URL. */
    public static function trimTransparentPng(string $path): bool
    {
        if (!str_starts_with($path, '/uploads/')) {
            return false;
        }

        $absolute = PUBLIC_PATH . ltrim($path, '/');
        $info = @getimagesize($absolute);
        if (!is_array($info) || ($info[2] ?? null) !== IMAGETYPE_PNG || !function_exists('imagecreatefrompng')) {
            return false;
        }

        $source = @imagecreatefrompng($absolute);
        if ($source === false) {
            return false;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $left = $width;
        $top = $height;
        $right = -1;
        $bottom = -1;

        for ($y = 0; $y < $height; $y++) {
            for ($x = 0; $x < $width; $x++) {
                $alpha = (imagecolorat($source, $x, $y) >> 24) & 0x7f;
                if ($alpha < 126) {
                    $left = min($left, $x);
                    $top = min($top, $y);
                    $right = max($right, $x);
                    $bottom = max($bottom, $y);
                }
            }
        }

        if ($right < $left || $bottom < $top || ($left === 0 && $top === 0 && $right === $width - 1 && $bottom === $height - 1)) {
            return false;
        }

        $margin = max(2, (int) round(min($width, $height) * 0.015));
        $left = max(0, $left - $margin);
        $top = max(0, $top - $margin);
        $cropWidth = min($width - $left, $right - $left + 1 + $margin * 2);
        $cropHeight = min($height - $top, $bottom - $top + 1 + $margin * 2);
        $cropped = imagecrop($source, ['x' => $left, 'y' => $top, 'width' => $cropWidth, 'height' => $cropHeight]);
        if ($cropped === false) {
            return false;
        }

        imagealphablending($cropped, false);
        imagesavealpha($cropped, true);
        $temporary = $absolute . '.trim.png';
        $saved = imagepng($cropped, $temporary, 6);
        if (!$saved || !@rename($temporary, $absolute)) {
            @unlink($temporary);
            return false;
        }

        @chmod($absolute, 0644);
        return true;
    }

    /** Create a square favicon from the mark at the left of a wide brand logo. */
    public static function faviconFromLogo(string $path): ?string
    {
        if (!str_starts_with($path, '/uploads/')) {
            return null;
        }

        $absolute = PUBLIC_PATH . ltrim($path, '/');
        $contents = @file_get_contents($absolute);
        $source = $contents === false ? false : @imagecreatefromstring($contents);
        if ($source === false) {
            return null;
        }

        $width = imagesx($source);
        $height = imagesy($source);
        $size = min($width, $height);
        $x = $width > $height * 1.35 ? 0 : (int) floor(($width - $size) / 2);
        $y = (int) floor(($height - $size) / 2);
        $square = imagecrop($source, ['x' => $x, 'y' => $y, 'width' => $size, 'height' => $size]);
        if ($square === false) {
            return null;
        }

        imagealphablending($square, false);
        imagesavealpha($square, true);
        $filename = 'favicon-' . bin2hex(random_bytes(8)) . '.png';
        $directory = PUBLIC_PATH . 'uploads/settings';
        if (!is_dir($directory) && !@mkdir($directory, 0733, true) && !is_dir($directory)) {
            return null;
        }

        $saved = imagepng($square, $directory . '/' . $filename, 6);
        if (!$saved) {
            return null;
        }

        @chmod($directory . '/' . $filename, 0644);
        return '/uploads/settings/' . $filename;
    }

    /**
     * Human readable max upload size from php.ini, used in admin help text.
     */
    public static function iniMaxLabel(): string
    {
        $value = (string) ini_get('upload_max_filesize');
        return $value !== '' ? $value : '2M';
    }

    private function __construct()
    {
    }
}
