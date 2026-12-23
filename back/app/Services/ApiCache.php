<?php

namespace App\Services;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

final class ApiCache
{
    private const VERSION_KEY = 'api:v1:version';

    public static function version(): int
    {
        $version = Cache::get(self::VERSION_KEY, 1);

        return is_numeric($version) ? (int) $version : 1;
    }

    /**
     * @template T
     *
     * @param  Closure(): T  $callback
     * @return T
     */
    public static function remember(string $key, Closure $callback, int $ttlSeconds = 600): mixed
    {
        $versionedKey = 'api:v1:v' . self::version() . ':' . $key;

        return Cache::remember($versionedKey, now()->addSeconds($ttlSeconds), $callback);
    }

    /**
     * Encode the list once per cache generation. Keep large Redis values compact
     * and leave HTTP content negotiation to the web server.
     */
    public static function listResponse(string $key, Closure $build): JsonResponse
    {
        $entry = self::remember('json-list:'.(function_exists('gzencode') ? 'z:' : 'raw:').$key, static function () use ($build): array {
            $json = response()->json($build())->getContent();

            if (strlen($json) >= 16384 && function_exists('gzencode')) {
                $compressed = gzencode($json, 1);
                if ($compressed !== false) {
                    return ['gzip' => base64_encode($compressed)];
                }
            }

            return ['json' => $json];
        });

        $json = $entry['json'] ?? gzdecode(base64_decode($entry['gzip'], true));

        return (new JsonResponse())->setJson($json);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
