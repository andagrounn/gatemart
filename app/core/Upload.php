<?php

declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

/**
 * Safe image upload handling.
 *
 * - The real MIME type is sniffed from file contents (finfo), never
 *   trusted from the client.
 * - Size is capped (2 MB by default, from config).
 * - The stored filename is generated server-side (random hex + a known
 *   extension), so a client filename can never influence the path.
 * - PHP execution is disabled in the uploads directory via .htaccess.
 */
class Upload
{
    /**
     * Validate an uploaded image and store it. Returns the stored filename.
     *
     * @throws InvalidArgumentException when the upload is invalid.
     */
    public static function image(array $file, ?string $targetDir = null): string
    {
        $config = app_config()['uploads'];
        $targetDir ??= $config['dir'];

        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            throw new InvalidArgumentException('The image failed to upload. Please try again.');
        }

        if (($file['size'] ?? 0) > $config['max_bytes']) {
            $mb = (int) ($config['max_bytes'] / 1048576);
            throw new InvalidArgumentException("The image is too large (maximum {$mb} MB).");
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);

        if (!isset($config['mimes'][$mime])) {
            throw new InvalidArgumentException('Only JPEG, PNG or WebP images are allowed.');
        }

        $filename = bin2hex(random_bytes(16)) . '.' . $config['mimes'][$mime];
        $target = rtrim($targetDir, '/') . '/' . $filename;

        $moved = is_uploaded_file($file['tmp_name'])
            ? move_uploaded_file($file['tmp_name'], $target)
            : rename($file['tmp_name'], $target); // test context

        if (!$moved) {
            throw new InvalidArgumentException('The image could not be saved. Please try again.');
        }

        return $filename;
    }
}
