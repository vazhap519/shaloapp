<?php

namespace App\Jobs;

use App\Models\Inquiry;
use App\Services\InquiryEmailNotifier;
use App\Services\TelegramNotifier;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class SendInquiryNotificationsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 30;

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [10, 30, 60];
    }

    public function __construct(
        public readonly int $inquiryId,
    ) {}

    public function handle(
        InquiryEmailNotifier $emailNotifier,
    ): void {
        $inquiry = Inquiry::query()->find($this->inquiryId);
        if ($inquiry === null) {
            return;
        }

        // Telegram retries must not repeat a delivered email.
        if ($this->attempts() <= 1) {
            $emailNotifier->notifyNewInquiry($inquiry);
        }

        if (config('services.telegram.enabled')) {
            app(TelegramNotifier::class)->notifyNewInquiry($inquiry);
        }
    }
}
