<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class StoreInquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'request_id' => ['nullable', 'uuid'],
            'confirmation_email' => ['nullable', 'email:rfc', 'max:254'],
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_info' => ['required', 'string', 'min:4', 'max:180'],
            'tour_id' => ['nullable', 'integer', 'exists:tours,id,is_active,1'],
            'message' => ['nullable', 'string', 'max:3000'],
            'preferred_channel' => ['nullable', 'string', 'in:whatsapp,telegram,phone'],
            'preferred_date' => ['nullable', 'date_format:Y-m-d'],
            'vehicle_name' => ['nullable', 'string', 'max:60', 'required_with:vehicle_total'],
            'vehicle_total' => ['nullable', 'numeric', 'required_with:vehicle_name'],
            'guests_count' => ['nullable', 'integer', 'min:1', 'max:8'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function after(): array
    {
        return [function (\Illuminate\Validation\Validator $validator): void {
            if ($validator->errors()->isNotEmpty() || ! $this->filled('tour_id') || ! $this->filled('preferred_date')) {
                return;
            }
            $tour = \App\Models\Tour::find($this->integer('tour_id'));
            $dates = $tour?->available_dates ?? [];
            $date = $this->input('preferred_date');
            if (($dates && ! in_array($date, $dates, true)) || $date < now('Asia/Tbilisi')->toDateString()) {
                $validator->errors()->add('preferred_date', 'Эта дата недоступна. Выберите другую дату.');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Пожалуйста, укажите ваше имя.',
            'name.min' => 'Имя должно содержать минимум 2 символа.',
            'contact_info.required' => 'Укажите телефон, WhatsApp или Telegram для связи.',
            'contact_info.min' => 'Контактные данные слишком короткие.',
            'tour_id.exists' => 'Выбранный тур не найден.',
            'guests_count.min' => 'Минимум 1 участник.',
            'guests_count.max' => 'Максимум 8 участников.',
            'website.max' => 'Подозрительная активность.',
        ];
    }
}
