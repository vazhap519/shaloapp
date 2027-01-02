<?php

namespace Tests\Feature\Api\V1;

use App\Services\ApiCache;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class CacheSecurityTest extends TestCase
{
    public function test_unknown_categories_do_not_create_cache_entries(): void
    {
        Cache::flush();

        $before = Cache::getStore()->all();

        $this->getJson('/api/v1/tours?category=invalid-category')
            ->assertOk()
            ->assertExactJson(['data' => []]);

        $after = Cache::getStore()->all();

        $apiEntries = static fn (array $entries): array =>
            array_filter(
                $entries,
                static fn (string $key): bool =>
                    str_starts_with($key, 'api:v1:'),
                ARRAY_FILTER_USE_KEY
            );

        $this->assertSame(
            $apiEntries($before),
            $apiEntries($after)
        );

        foreach (range(1, 10) as $index) {
            $this->getJson(
                '/api/v1/tours?category=invalid-'.$index
            )->assertOk()->assertExactJson(['data' => []]);
        }

        $this->assertSame(
            $apiEntries($before),
            $apiEntries(Cache::getStore()->all())
        );
    }

    public function test_array_category_returns_safe_response(): void
    {
        $this->getJson('/api/v1/tours?category%5B%5D=wine')
            ->assertOk()
            ->assertExactJson(['data' => []]);
    }

    public function test_cache_flush_changes_generation(): void
    {
        Cache::flush();

        $before = ApiCache::version();

        ApiCache::flush();
        $first = ApiCache::version();

        ApiCache::flush();
        $second = ApiCache::version();

        $this->assertNotSame($before, $first);
        $this->assertNotSame($first, $second);
    }
}
