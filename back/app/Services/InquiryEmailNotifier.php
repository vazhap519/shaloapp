<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\Setting;
use Illuminate\Support\Facades\Mail;

final class InquiryEmailNotifier
{
    public function notifyNewInquiry(Inquiry $inquiry): void
    {
        if (app()->environment('testing')) {
            return;
        }

        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['log', 'array'], true)) {
            return;
        }

        $setting = Setting::query()->first(['booking_email', 'email']);
        $recipient = trim((string) ($setting?->booking_email ?: ($setting?->email ?? '')));

        if ($recipient === '' || ! filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        $inquiry->loadMissing('tour:id,title');

        $lines = [
            'Новая заявка с сайта GeoTours',
            '',
            'Имя: ' . $inquiry->name,
            'Контакт: ' . $inquiry->contact_info,
        ];

        if ($inquiry->confirmation_email) {
            $lines[] = 'Email: '.$inquiry->confirmation_email;
        }

        if ($inquiry->tour !== null) {
            $lines[] = 'Тур: ' . $inquiry->tour->title;
        }
        if (filled($inquiry->preferred_date)) {
            $lines[] = 'Дата: ' . $inquiry->preferred_date;
        }
        if ($inquiry->guests_count !== null) {
            $lines[] = 'Гостей: ' . $inquiry->guests_count;
        }
        if (filled($inquiry->preferred_channel)) {
            $lines[] = 'Канал связи: ' . $inquiry->preferred_channel;
        }
        if (filled($inquiry->message)) {
            $lines[] = 'Сообщение: ' . $inquiry->message;
        }

        try {
            Mail::raw(implode("\n", $lines), function ($message) use ($recipient, $inquiry): void {
                $message->to($recipient)
                    ->subject('Новая заявка GeoTours #' . $inquiry->id . ' — ' . $inquiry->name);
            });
        } catch (\Throwable $error) {
            // Keep the booking and avoid retrying the already processed Telegram notification.
            logger()->warning('Inquiry email delivery failed', [
                'inquiry_id' => $inquiry->getKey(),
                'exception_type' => $error::class,
            ]);
        }
    }
}
