<?php

namespace Tests\Feature\Api\V1;

use App\Models\Faq;
use App\Models\Review;
use App\Models\Setting;
use App\Models\Tour;
use App\Models\Video;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\TestCase;

class ContentApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Cache::flush();
    }

    private function createSetting(): Setting
    {
        return Setting::query()->create([
            'site_name' => 'GeoTours',
            'site_tagline' => 'Georgia Travel',
            'hero_title' => 'Авторские туры по Грузии',
            'hero_subtitle' => 'Поездки с заботой и местными гидами.',
            'about_title' => 'О компании GeoTours',
            'phone' => '+995 555 123 456',
            'email' => 'info@geotours.ge',
            'address' => 'Тбилиси, проспект Руставели 14',
            'whatsapp_number' => '995555123456',
            'whatsapp_url' => 'https://wa.me/995555123456',
            'telegram_username' => 'geotours_ge',
            'telegram_url' => 'https://t.me/geotours_ge',
            'ga_measurement_id' => 'G-TEST123456',
            'yandex_metrika_id' => '98765432',
            'google_site_verification' => 'google-verify-code',
            'yandex_verification' => 'yandex-verify-code',
            'telegram_bot_token' => '123456:SUPER_SECRET_BOT_TOKEN',
            'telegram_chat_id' => '-100999888777',
        ]);
    }

    public function test_settings_endpoint_returns_public_fields_and_hides_telegram_secrets(): void
    {
        $this->createSetting();

        $response = $this->getJson('/api/v1/settings');

        $response->assertStatus(200)
            ->assertJsonPath('data.site_name', 'GeoTours')
            ->assertJsonPath('data.analytics.ga_measurement_id', 'G-TEST123456')
            ->assertJsonPath('data.analytics.yandex_metrika_id', '98765432')
            ->assertJsonPath('data.analytics.google_site_verification', 'google-verify-code')
            ->assertJsonMissingPath('data.telegram_bot_token')
            ->assertJsonMissingPath('data.telegram_chat_id')
            ->assertJsonMissingPath('data.analytics.telegram_bot_token');

        $rawContent = $response->getContent();
        $this->assertIsString($rawContent);
        $this->assertStringNotContainsString('SUPER_SECRET_BOT_TOKEN', $rawContent);
        $this->assertStringNotContainsString('-100999888777', $rawContent);
    }

    public function test_reviews_endpoint_returns_active_ordered_and_filters_by_tour(): void
    {
        $tour = Tour::query()->create([
            'title' => 'Тур для отзыва',
            'slug' => 'review-tour',
            'short_description' => 'Кратко',
            'full_description' => 'Подробно',
            'duration_days' => '1 день',
            'price' => 50,
            'is_active' => true,
        ]);

        Review::query()->create([
            'tour_id' => $tour->id,
            'author_name' => 'Елена',
            'rating' => 5,
            'text' => 'Отличный тур!',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Review::query()->create([
            'tour_id' => null,
            'author_name' => 'Общий отзыв',
            'rating' => 5,
            'text' => 'Спасибо команде!',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Review::query()->create([
            'tour_id' => $tour->id,
            'author_name' => 'Неактивный отзыв',
            'rating' => 4,
            'text' => 'Скрыто',
            'is_active' => false,
            'sort_order' => 0,
        ]);

        $this->getJson('/api/v1/reviews')
            ->assertStatus(200)
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.author_name', 'Елена');

        $this->getJson('/api/v1/reviews?tour_id=' . $tour->id)
            ->assertStatus(200)
            ->assertJsonCount(2, 'data');
    }

    public function test_faqs_endpoint_filters_by_page_and_tour_id(): void
    {
        $tour = Tour::query()->create([
            'title' => 'Тур FAQ',
            'slug' => 'faq-tour',
            'short_description' => 'Кратко',
            'full_description' => 'Подробно',
            'duration_days' => '1 день',
            'price' => 60,
            'is_active' => true,
        ]);

        Faq::query()->create([
            'page' => 'contacts',
            'question' => 'Где находится офис?',
            'answer' => 'На проспекте Руставели 14.',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Faq::query()->create([
            'page' => 'about',
            'question' => 'Сколько лет вы работаете?',
            'answer' => 'С 2018 года.',
            'is_active' => true,
            'sort_order' => 2,
        ]);

        Faq::query()->create([
            'tour_id' => $tour->id,
            'page' => 'tours',
            'question' => 'Что взять с собой в горы?',
            'answer' => 'Тёплую куртку и удобную обувь.',
            'is_active' => true,
            'sort_order' => 3,
        ]);

        $this->getJson('/api/v1/faqs?page=contacts')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.question', 'Где находится офис?');

        $this->getJson('/api/v1/faqs?tour_id=' . $tour->id)
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.question', 'Что взять с собой в горы?');
    }

    public function test_videos_endpoint_returns_active_videos_ordered(): void
    {
        Video::query()->create([
            'title' => 'Видео Казбеги',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'duration_label' => '01:30',
            'is_active' => true,
            'sort_order' => 1,
        ]);

        Video::query()->create([
            'title' => 'Скрытое видео',
            'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ',
            'is_active' => false,
            'sort_order' => 2,
        ]);

        $this->getJson('/api/v1/videos')
            ->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Видео Казбеги');
    }
}
