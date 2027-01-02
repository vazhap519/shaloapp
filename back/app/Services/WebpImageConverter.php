<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

final class WebpImageConverter
{
    /**
     * Converts a local public-disk raster image (jpg/jpeg/png) to a separate .webp file,
     * returning the new relative .webp path (or original path if already webp/unreadable).
     */
    public static function convertPublicPathToWebp(?string $relativePath, int $quality = 82): ?string
    {
        if ($relativePath === null || trim($relativePath) === '') {
            return $relativePath;
        }

        $trimmed = ltrim(trim($relativePath), '/');

        if (
            str_starts_with($trimmed, 'http://') ||
            str_starts_with($trimmed, 'https://') ||
            str_ends_with(strtolower($trimmed), '.webp')
        ) {
            return $relativePath;
        }

        if (! function_exists('imagewebp')) {
            return $relativePath;
        }

        $disk = Storage::disk('public');
        if (! $disk->exists($trimmed)) {
            return $relativePath;
        }

        $sourceFullPath = $disk->path($trimmed);
        $raw = @file_get_contents($sourceFullPath);
        if ($raw === false) {
            return $relativePath;
        }

        $image = @imagecreatefromstring($raw);
        if ($image === false) {
            return $relativePath;
        }

        if (! imageistruecolor($image)) {
            imagepalettetotruecolor($image);
        }
        imagealphablending($image, true);
        imagesavealpha($image, true);

        $stem = preg_replace('/\\.[^.\\/]+$/', '', $trimmed);
        $webpRelativePath = $stem.'-'.substr(hash('sha256', $quality.':'.$raw), 0, 16).'.webp';
        $target = $disk->path($webpRelativePath);
        if (is_file($target) && @getimagesize($target)) {
            return $webpRelativePath;
        }

        $temp = tempnam(dirname($target), '.webp-');
        if ($temp === false) {
            return $relativePath;
        }

        try {
            if (@imagewebp($image, $temp, $quality) && @getimagesize($temp)
                && chmod($temp, 0644) && rename($temp, $target)) {
                return $webpRelativePath;
            }
        } finally {
            if (is_file($temp)) {
                unlink($temp);
            }
        }

        return $relativePath;
    }
}
