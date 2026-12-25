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
        if (isset($data['vehicle_name']) || (isset($data['tour_id'], $data['guests_count']) && empty($data['telegram_chat_id']))) {
            $tour = \App\Models\Tour::find($data['tour_id'] ?? null);
            if ($tour?->vehicle_options || isset($data['vehicle_name'])) {
                $option = collect($tour?->vehicle_options ?? [])->firstWhere('name', '===', $data['vehicle_name'] ?? null);
                if (! $option || empty($data['guests_count']) || $data['guests_count'] > $option['capacity']) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'vehicle_name' => 'Выберите автомобиль с достаточным числом мест.',
                    ]);
                }
                $total = round($option['rate'] * $tour->day_count, 2);
                if ((float) ($data['vehicle_total'] ?? -1) !== $total) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'vehicle_total' => 'Цена изменилась. Обновите страницу тура.',
                    ]);
                }
                $data['message'] = trim(sprintf("Автомобиль: %s (%d мест). %s × %d = %s %s\n%s",
                    $option['name'], $option['capacity'], $option['rate'], $tour->day_count,
                    $total, $tour->currency, $data['message'] ?? ''));
            }
        }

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
