<?php

namespace Tests\Feature\Api\V1;

use App\Models\Inquiry;
use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class InquiriesApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_inquiry_queues_one_notification_in_database(): void
    {
        config(['queue.default' => 'database']);

        $this->postJson('/api/v1/inquiries', [
            'name' => 'Queue Test',
            'contact_info' => '+7 999 123-45-67',
        ])->assertCreated();

        $this->assertDatabaseCount('jobs', 1);
        $job = app('queue')->connection('database')->pop();
        $this->assertNotNull($job);
        $this->assertSame(\App\Jobs\SendInquiryNotificationsJob::class, $job->resolveName());
    }

    public function test_store_creates_inquiry_and_returns_201(): void
    {
        $tour = Tour::query()->create([
            'title' => 'Тестовый тур в Сванетию',
            'slug' => 'svaneti-test',
            'short_description' => 'Кратко',
            'full_description' => 'Подробно',
            'duration_days' => '3 дня',
            'price' => 290,
            'is_active' => true,
        ]);

        $response = $this->postJson('/api/v1/inquiries', [
            'name' => 'Михаил',
            'contact_info' => '+7 999 123-45-67',
            'tour_id' => $tour->id,
            'preferred_channel' => 'whatsapp',
            'preferred_date' => '2026-06-15',
            'guests_count' => 2,
            'message' => 'Хотим забронировать тур на июнь.',
        ]);

        $response->assertStatus(201)
            ->assertJsonPath('data.name', 'Михаил')
            ->assertJsonPath('data.status', Inquiry::STATUS_NEW)
            ->assertJsonPath('data.tour_id', $tour->id);

        $this->assertDatabaseHas('inquiries', [
            'name' => 'Михаил',
            'contact_info' => '+7 999 123-45-67',
            'tour_id' => $tour->id,
            'status' => Inquiry::STATUS_NEW,
        ]);
    }

    public function test_store_validates_required_fields_with_russian_messages(): void
    {
        $response = $this->postJson('/api/v1/inquiries', [
            'name' => '',
            'contact_info' => '',
        ]);

        $response->assertStatus(422)
            ->assertJsonPath('errors.name.0', 'Пожалуйста, укажите ваше имя.')
            ->assertJsonPath('errors.contact_info.0', 'Укажите телефон, WhatsApp или Telegram для связи.');
    }

    public function test_store_rejects_filled_honeypot_website_field(): void
    {
        $response = $this->postJson('/api/v1/inquiries', [
            'name' => 'Bot Name',
            'contact_info' => '+7 999 000-00-00',
            'website' => 'https://spam-link.example',
        ]);

        $response->assertStatus(422)
            ->assertJsonValidationErrors(['website']);

        $this->assertDatabaseCount('inquiries', 0);
    }

    public function test_store_is_rate_limited_after_10_requests_per_minute(): void
    {
        RateLimiter::clear('10.0.0.99');

        $payload = [
            'name' => 'Анна',
            'contact_info' => '+7 999 555-00-11',
        ];

        for ($i = 0; $i < 10; $i++) {
            $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
                ->postJson('/api/v1/inquiries', $payload)
                ->assertStatus(201);
        }

        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.99'])
            ->postJson('/api/v1/inquiries', $payload)
            ->assertStatus(429);
    }
}
