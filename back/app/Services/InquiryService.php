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
        $inquiry = Inquiry::query()->create([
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
        ]);

        SendInquiryNotificationsJob::dispatch($inquiry->id);

        return $inquiry;
    }
}
