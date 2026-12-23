<?php

namespace Tests\Feature\Api\V1;

use App\Jobs\NotifyTouristInquiryStatusJob;
use App\Jobs\SendInquiryNotificationsJob;
use App\Models\Inquiry;
use App\Services\TelegramNotifier;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class BotDisabledTest extends TestCase
{
    use RefreshDatabase;

    public function test_web_app_works_without_a_bot(): void
    {
        $this->assertFalse(config('services.telegram.enabled'));
        $this->assertFalse(app('router')->has('api.v1.telegram.webhook'));
        $this->postJson('/api/v1/telegram/webhook', [])->assertNotFound();
        $this->assertArrayNotHasKey('telegram:poll', Artisan::all());
        $this->assertArrayNotHasKey('telegram:setup', Artisan::all());

        Queue::fake();
        $this->postJson('/api/v1/inquiries', [
            'name' => 'Web User', 'contact_info' => 'web@example.test',
        ])->assertCreated();
        Queue::assertPushed(SendInquiryNotificationsJob::class);
        $inquiry = Inquiry::query()->firstOrFail();
        $inquiry->update(['telegram_chat_id' => '123', 'status' => Inquiry::STATUS_CONFIRMED]);
        Queue::assertNotPushed(NotifyTouristInquiryStatusJob::class);

        app()->bind(TelegramNotifier::class, function () {
            throw new \LogicException('Bot should not be resolved');
        });
        app()->call([new SendInquiryNotificationsJob($inquiry->id), 'handle']);
        app()->call([new NotifyTouristInquiryStatusJob($inquiry->id, $inquiry->status), 'handle']);
    }
}
