<?php

namespace App\Services;

use Closure;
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

    public static function flush(): void
    {
        Cache::forever(self::VERSION_KEY, self::version() + 1);
    }
}
