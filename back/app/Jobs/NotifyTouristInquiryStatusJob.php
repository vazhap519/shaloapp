<?php

namespace App\Jobs;

use App\Models\Inquiry;
use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class NotifyTouristInquiryStatusJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 20;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public readonly int $inquiryId,
        public readonly string $status,
    ) {}

    public function handle(): void
    {
        if (! config('services.telegram.enabled')) {
            return;
        }

        $inquiry = Inquiry::query()->with('tour')->find($this->inquiryId);
        if ($inquiry === null || blank($inquiry->telegram_chat_id)) {
            return;
        }

        app(TelegramNotifier::class)->notifyTouristStatusChanged($inquiry, $this->status);
    }
}
