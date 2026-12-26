<?php

namespace App\Services;

use Closure;
use Illuminate\Cache\RedisStore;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;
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

    /** Serialize cold Redis fills for the same list and generation only. */
    private static function cachedList(string $key, Closure $build): array
    {
        $key = 'api:v1:v'.self::version().':json-list:'.(function_exists('gzencode') ? 'z:' : 'raw:').$key;
        $fill = static fn (): array => Cache::remember($key, 600, $build);
        if (! (Cache::getStore() instanceof RedisStore)) {
            return $fill();
        }

        $hit = Cache::get($key);
        if ($hit !== null) {
            return $hit;
        }

        try {
            // Recheck after acquiring the lock. Never stall all readers on a failed builder.
            return Cache::lock('fill:'.sha1($key), 15)
                ->betweenBlockedAttemptsSleepFor(20)
                ->block(3, $fill);
        } catch (LockTimeoutException) {
            return $fill();
        }
    }

    public static function listResponse(string $key, Closure $build): JsonResponse|Response
    {
        $entry = self::cachedList($key, static function () use ($build): array {
            $json = response()->json($build())->getContent();

            if (strlen($json) >= 16384 && function_exists('gzencode')) {
                $compressed = gzencode($json, 1);
                if ($compressed !== false) {
                    return ['gzip' => base64_encode($compressed)];
                }
            }

            return ['json' => $json];
        });

        $headers = ['Vary' => 'Accept-Encoding'];
        if (isset($entry['gzip'])) {
            $bytes = base64_decode($entry['gzip'], true);
            // Only fast-path an explicit, unweighted gzip token. Respect gzip;q=0.
            $encodings = strtolower((string) request()->header('Accept-Encoding'));
            if (in_array('gzip', array_map('trim', explode(',', $encodings)), true)) {
                return response($bytes, 200, $headers + [
                    'Content-Type' => 'application/json',
                    'Content-Encoding' => 'gzip',
                ]);
            }
            $entry['json'] = gzdecode($bytes);
        }

        return (new JsonResponse(null, 200, $headers))->setJson($entry['json']);
    }

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, random_int(2, PHP_INT_MAX));
    }
}
