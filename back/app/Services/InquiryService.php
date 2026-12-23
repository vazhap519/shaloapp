<?php

namespace App\Services;

use App\Jobs\SendInquiryNotificationsJob;
use App\Models\Inquiry;

final class InquiryService
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): Inquiry
    {
        $attributes = [
            'confirmation_email' => $data['confirmation_email'] ?? null,
            'name' => $data['name'],
            'contact_info' => $data['contact_info'],
            'tour_id' => $data['tour_id'] ?? null,
            'message' => $data['message'] ?? null,
            'preferred_channel' => $data['preferred_channel'] ?? null,
            'telegram_chat_id' => $data['telegram_chat_id'] ?? null,
            'source' => $data['source'] ?? Inquiry::SOURCE_WEBSITE,
            'preferred_date' => $data['preferred_date'] ?? null,
            'guests_count' => $data['guests_count'] ?? null,
            'status' => Inquiry::STATUS_NEW,
        ];

        if (filled($data['request_id'] ?? null)) {
            $key = hash('sha256', $data['request_id'].json_encode($attributes, JSON_THROW_ON_ERROR));
            $inquiry = Inquiry::query()->firstOrCreate(['request_key' => $key], $attributes);
            if (! $inquiry->wasRecentlyCreated) {
                return $inquiry;
            }
        } else {
            $inquiry = Inquiry::query()->create($attributes);
        }

        SendInquiryNotificationsJob::dispatch($inquiry->id);
        if ($inquiry->confirmation_email && config('mail.receipts') && config('mail.default') === 'smtp') {
            \App\Jobs\SendInquiryReceipt::dispatch($inquiry->id);
        }

        return $inquiry;
    }
}
