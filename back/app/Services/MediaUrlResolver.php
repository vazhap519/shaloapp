<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

final class MediaUrlResolver
{
    public static function resolve(?string $path): ?string
    {
        if ($path === null || trim($path) === '') {
            return null;
        }

        $trimmed = trim($path);

        if (str_starts_with($trimmed, 'http://') || str_starts_with($trimmed, 'https://')) {
            return $trimmed;
        }

        $cleanPath = ltrim(preg_replace('#^/?storage/#', '', $trimmed) ?? $trimmed, '/');

        // Legacy settings may reference demo images absent from this installation.
        if (str_starts_with($cleanPath, 'settings/') && ! Storage::disk('public')->exists($cleanPath)) {
            return null;
        }

        return url('storage/' . $cleanPath);
    }

    /**
     * @param  array<int, string>|null  $paths
     * @return array<int, string>
     */
    public static function resolveMany(?array $paths): array
    {
        if (empty($paths)) {
            return [];
        }

        $resolved = [];

        foreach ($paths as $path) {
            if (! is_string($path)) {
                continue;
            }

            $url = self::resolve($path);
            if ($url !== null) {
                $resolved[] = $url;
            }
        }

        return $resolved;
    }

    public static function fromModelSingle(
        HasMedia $model,
        string $collection,
        string $conversion = 'webp',
        ?string $fallbackPath = null
    ): ?string {
        $media = $model->getFirstMedia($collection);
        if ($media !== null) {
            return self::resolveMediaItem($media, $conversion);
        }

        return self::resolve($fallbackPath);
    }

    /**
     * @param  array<int, string>|null  $fallbackPaths
     * @return array<int, string>
     */
    public static function fromModelMany(
        HasMedia $model,
        string $collection,
        string $conversion = 'webp',
        ?array $fallbackPaths = null
    ): array {
        $items = $model->getMedia($collection);
        if ($items->isNotEmpty()) {
            return $items
                ->map(fn (Media $media): string => self::resolveMediaItem($media, $conversion))
                ->values()
                ->all();
        }

        return self::resolveMany($fallbackPaths);
    }

    private static function resolveMediaItem(Media $media, string $conversion): string
    {
        $url = ($conversion !== '' && $media->hasGeneratedConversion($conversion))
            ? $media->getUrl($conversion)
            : $media->getUrl();

        if (str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
            return $url;
        }

        return url($url);
    }
}
