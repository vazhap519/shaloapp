<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

final class InquiryEmailNotifier
{
    public function notifyNewInquiry(Inquiry $inquiry): void
    {
        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['log', 'array'], true) || (app()->environment('testing') && config("mail.mailers.$mailer.transport") !== 'array')) {
            return;
        }

        $setting = Setting::query()->first(['booking_email', 'email']);
        $addresses = [$setting?->booking_email ?: $setting?->email];
        if ($inquiry->tour_id !== null) {
            $admin = trim((string) config('mail.booking_admin'));
            if ($admin === '') {
                $accounts = User::query()->limit(2)->pluck('email');
                $admin = $accounts->count() === 1 ? $accounts->first() : null;
            }
            $addresses[] = $admin;
        }
        $recipients = collect($addresses)->map(fn ($email) => trim((string) $email))
            ->filter(fn ($email) => filter_var($email, FILTER_VALIDATE_EMAIL))
            ->unique(fn ($email) => strtolower($email));
        if ($recipients->isEmpty()) {
            return;
        }

        $inquiry->loadMissing('tour:id,title');

        $lines = [
            'Новая заявка с сайта Shalo Tours',
            '',
            'Имя: '.$inquiry->name,
            'Контакт: '.$inquiry->contact_info,
        ];

        if ($inquiry->confirmation_email) {
            $lines[] = 'Email: '.$inquiry->confirmation_email;
        }

        if ($inquiry->tour !== null) {
            $lines[] = 'Тур: '.$inquiry->tour->title;
        }
        if (filled($inquiry->preferred_date)) {
            $lines[] = 'Дата: '.$inquiry->preferred_date;
        }
        if ($inquiry->guests_count !== null) {
            $lines[] = 'Гостей: '.$inquiry->guests_count;
        }
        if (filled($inquiry->preferred_channel)) {
            $lines[] = 'Канал связи: '.$inquiry->preferred_channel;
        }
        if (filled($inquiry->message)) {
            $lines[] = 'Сообщение: '.$inquiry->message;
        }

        foreach ($recipients as $recipient) {
            try {
                Mail::raw(implode("\n", $lines), function ($message) use ($recipient, $inquiry): void {
                    $message->to($recipient)
                        ->subject('Новая заявка Shalo Tours #'.$inquiry->id.' — '.$inquiry->name);
                });
            } catch (\Throwable $error) {
                // Keep the booking and continue with other recipients.
                logger()->warning('Inquiry email delivery failed', [
                    'inquiry_id' => $inquiry->getKey(),
                    'exception_type' => $error::class,
                ]);
            }
        }
    }
}
