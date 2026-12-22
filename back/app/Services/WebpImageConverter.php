<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

final class WebpImageConverter
{
    /**
     * Converts a local public-disk raster image (jpg/jpeg/png) to .webp in place,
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

        $webpRelativePath = preg_replace('/\.[^.]+$/', '.webp', $trimmed) ?: ($trimmed . '.webp');
        $webpFullPath = $disk->path($webpRelativePath);

        $saved = @imagewebp($image, $webpFullPath, $quality);
        imagedestroy($image);

        if ($saved && file_exists($webpFullPath)) {
            if ($webpFullPath !== $sourceFullPath) {
                @unlink($sourceFullPath);
            }

            return $webpRelativePath;
        }

        return $relativePath;
    }
}
