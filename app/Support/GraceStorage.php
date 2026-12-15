<?php

namespace App\Support;

class GraceStorage
{
    /**
     * Get the base directory for Grace uploaded files and documents.
     */
    public static function basePath(): string
    {
        $configured = config('filesystems.grace_storage_path');
        $base = !empty($configured) ? $configured : public_path();

        return rtrim($base, '/\\');
    }

    /**
     * Resolve a full path inside the Grace storage directory.
     */
    public static function path(string $relativePath = ''): string
    {
        $relative = ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, trim($relativePath)), DIRECTORY_SEPARATOR);
        if ($relative === '') {
            return self::basePath();
        }

        return self::basePath() . DIRECTORY_SEPARATOR . $relative;
    }

    /**
     * Ensure a subdirectory inside Grace storage exists and return its full path.
     */
    public static function ensureDir(string $relativeDir): string
    {
        $dir = self::path($relativeDir);
        if (!is_dir($dir)) {
            mkdir($dir, 0775, true);
        }

        return $dir;
    }

    /**
     * Resolve an existing file path from Grace storage.
     */
    public static function resolveExistingPath(string $relativePath): ?string
    {
        $relative = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relative === '' || str_contains($relative, '..')) {
            return null;
        }

        $fullPath = self::path($relative);
        if (is_file($fullPath)) {
            return $fullPath;
        }

        return null;
    }

    /**
     * Delete a file from Grace storage.
     */
    public static function delete(string $relativePath): void
    {
        $relative = ltrim(str_replace('\\', '/', trim($relativePath)), '/');
        if ($relative === '' || str_contains($relative, '..')) {
            return;
        }

        $fullPath = self::path($relative);
        if (is_file($fullPath)) {
            @unlink($fullPath);
        }
    }
}
