<?php

namespace App\Core;

use CodeIgniter\HTTP\Files\UploadedFile;

/**
 * Shared helper for safe image uploads (logos) with cleanup on replacement/deletion.
 */
class FileUploadService
{
    public static function handleLogoUpload(
        ?UploadedFile $file,
        string $existingFilename = '',
        bool $removeRequested = false,
        string $subdir = 'uploads/logos'
    ): string {
        $dir = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . trim($subdir, '/');

        if ($file && $file->isValid() && ! $file->hasMoved()) {
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $newName = $file->getRandomName();
            $file->move($dir, $newName);
            self::deleteFile($existingFilename, $subdir);

            return $newName;
        }

        if ($removeRequested) {
            self::deleteFile($existingFilename, $subdir);

            return '';
        }

        return $existingFilename;
    }

    public static function deleteFile(string $filename, string $subdir = 'uploads/logos'): void
    {
        $clean = basename(trim($filename));
        if ($clean === '') {
            return;
        }

        $path = rtrim(FCPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . trim($subdir, '/') . DIRECTORY_SEPARATOR . $clean;
        if (is_file($path)) {
            unlink($path);
        }
    }
}
