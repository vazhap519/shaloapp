<?php

namespace Tests\Feature\Api\V1;

use App\Models\Post;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class PostsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createPost(array $overrides = []): Post
    {
        return Post::query()->create(array_merge([
            'title' => 'Когда ехать в Грузию',
            'slug' => 'post-' . uniqid(),
            'category' => 'tips',
            'excerpt' => 'Краткий анонс статьи.',
            'content' => '<p>Полный текст путеводителя по Грузии.</p>',
            'author_name' => 'Редакция GeoTours',
            'reading_time_minutes' => 5,
            'meta_title' => 'Когда ехать в Грузию — GeoTours',
            'meta_description' => 'Советы по сезонам в Грузии.',
            'seo_keywords' => ['Грузия', 'сезон'],
            'is_published' => true,
            'published_at' => now(),
            'sort_order' => 1,
        ], $overrides));
    }

    public function test_index_returns_published_posts_without_full_content(): void
    {
        $second = $this->createPost(['title' => 'Вторая', 'slug' => 'second-post', 'sort_order' => 2]);
        $first = $this->createPost(['title' => 'Первая', 'slug' => 'first-post', 'sort_order' => 1]);
        $this->createPost(['title' => 'Черновик', 'slug' => 'draft-post', 'is_published' => false, 'sort_order' => 0]);

        $response = $this->getJson('/api/v1/posts');

        $response->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.slug', $first->slug)
            ->assertJsonPath('data.1.slug', $second->slug)
            ->assertJsonMissingPath('data.0.content');
    }

    public function test_show_returns_full_post_or_404_for_unpublished(): void
    {
        $post = $this->createPost(['slug' => 'published-guide']);
        $this->createPost(['slug' => 'hidden-guide', 'is_published' => false]);

        $this->getJson('/api/v1/posts/' . $post->slug)
            ->assertStatus(200)
            ->assertJsonPath('data.slug', 'published-guide')
            ->assertJsonPath('data.content', '<p>Полный текст путеводителя по Грузии.</p>');

        $this->getJson('/api/v1/posts/hidden-guide')->assertStatus(404);
        $this->getJson('/api/v1/posts/non-existent')->assertStatus(404);
    }

    public function test_updating_post_invalidates_api_cache(): void
    {
        $post = $this->createPost(['title' => 'Старый заголовок', 'slug' => 'cache-post']);

        $this->getJson('/api/v1/posts')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Старый заголовок');

        $post->update(['title' => 'Новый заголовок']);

        $this->getJson('/api/v1/posts')
            ->assertStatus(200)
            ->assertJsonPath('data.0.title', 'Новый заголовок');
    }
}
