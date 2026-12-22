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
            'name' => ['required', 'string', 'min:2', 'max:120'],
            'contact_info' => ['required', 'string', 'min:4', 'max:180'],
            'tour_id' => ['nullable', 'integer', 'exists:tours,id'],
            'message' => ['nullable', 'string', 'max:3000'],
            'preferred_channel' => ['nullable', 'string', 'in:whatsapp,telegram,phone'],
            'preferred_date' => ['nullable', 'string', 'max:64'],
            'guests_count' => ['nullable', 'integer', 'min:1', 'max:50'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Пожалуйста, укажите ваше имя.',
            'name.min' => 'Имя должно содержать минимум 2 символа.',
            'contact_info.required' => 'Укажите телефон, WhatsApp или Telegram для связи.',
            'contact_info.min' => 'Контактные данные слишком короткие.',
            'tour_id.exists' => 'Выбранный тур не найден.',
            'guests_count.min' => 'Минимум 1 участник.',
            'guests_count.max' => 'Максимум 50 участников.',
            'website.max' => 'Подозрительная активность.',
        ];
    }
}
