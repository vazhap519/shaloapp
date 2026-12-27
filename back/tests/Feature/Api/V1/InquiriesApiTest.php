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
            'preferred_date' => now('Asia/Tbilisi')->addDays(30)->toDateString(),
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

    public function test_repeat_submission_is_stored_once_and_keeps_history(): void
    {
        \Illuminate\Support\Facades\Queue::fake();
        config(['mail.default' => 'smtp', 'mail.receipts' => true]);
        $payload = [
            'request_id' => (string) \Illuminate\Support\Str::uuid(),
            'confirmation_email' => 'guest@example.test',
            'name' => 'Анна',
            'contact_info' => 'qa@example.test',
        ];
        $this->postJson('/api/v1/inquiries', $payload)->assertCreated();
        $this->postJson('/api/v1/inquiries', $payload)->assertCreated();
        $this->assertDatabaseCount('inquiries', 1);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendInquiryReceipt::class, 1);
        \Illuminate\Support\Facades\Queue::assertPushed(\App\Jobs\SendInquiryNotificationsJob::class, 1);
        $row = Inquiry::firstOrFail();
        $row->update(['status' => Inquiry::STATUS_IN_PROGRESS]);
        $row->update(['status' => Inquiry::STATUS_CONFIRMED]);
        $this->assertSame(['in_progress', 'confirmed'], array_column($row->fresh()->status_history, 'to'));
    }

    public function test_dates_match_the_tour_schedule(): void
    {
        $tour = Tour::create([
            'title' => 'Test', 'slug' => 'calendar-test', 'short_description' => 'Test',
            'full_description' => 'Test', 'duration_days' => '1', 'price' => 100,
            'available_dates' => ['2099-04-01'], 'is_active' => true,
        ]);
        $payload = ['guests_count' => 2, 'tour_id' => $tour->id, 'name' => 'Test', 'contact_info' => 'qa@example.test'];
        $this->postJson('/api/v1/inquiries', $payload + ['preferred_date' => '2099-04-02'])
            ->assertJsonValidationErrors('preferred_date');
        $this->postJson('/api/v1/inquiries', $payload + ['preferred_date' => '2099-04-01'])
            ->assertCreated();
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
