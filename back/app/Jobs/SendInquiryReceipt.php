<?php

namespace App\Jobs;

use App\Models\Inquiry;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class SendInquiryReceipt implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $backoff = 60;

    public int $timeout = 25;

    public function __construct(public readonly int $inquiryId) {}

    public function handle(): void
    {
        if (! config('mail.receipts') || config('mail.default') !== 'smtp') {
            return;
        }
        $inquiry = Inquiry::find($this->inquiryId);
        $email = $inquiry?->confirmation_email;
        if (! $email || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        RateLimiter::attempt('receipt:'.hash('sha256', strtolower($email)), 3, function () use ($email): void {
            Mail::raw(
                "Заявка №{$this->inquiryId} получена. Это не подтверждение брони. Гид свяжется с вами для уточнения даты и мест.",
                fn ($mail) => $mail->to($email)->subject("ShaloTours — заявка №{$this->inquiryId} получена"),
            );
        }, 3600);
    }
}
