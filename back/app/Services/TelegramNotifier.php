<?php

namespace App\Services;

use App\Models\Inquiry;
use App\Services\Telegram\TelegramApiClient;

final class TelegramNotifier
{
    public function __construct(
        private readonly TelegramApiClient $client = new TelegramApiClient(),
    ) {}

    public function notifyNewInquiry(Inquiry $inquiry): void
    {
        if (app()->environment('testing') && ! config('services.telegram.allow_in_tests', false)) {
            return;
        }

        if ($this->client->getToken() === '') {
            return;
        }

        $chatId = $this->client->getAdminChatId();
        if ($chatId === '') {
            return;
        }

        $this->client->sendMessage(
            $chatId,
            $this->formatInquiryMessage($inquiry),
            $this->buildAdminStatusKeyboard($inquiry),
        );
    }

    public function notifyTouristStatusChanged(Inquiry $inquiry, ?string $statusOverride = null): void
    {
        if (app()->environment('testing') && ! config('services.telegram.allow_in_tests', false)) {
            return;
        }

        $token = $this->client->getToken();
        $touristChatId = trim((string) ($inquiry->telegram_chat_id ?? ''));

        if ($token === '' || $touristChatId === '') {
            return;
        }

        $status = $statusOverride ?? (string) $inquiry->status;
        $inquiry->loadMissing('tour:id,title');

        $headline = match ($status) {
            Inquiry::STATUS_IN_PROGRESS => '⏳ <b>Ваша заявка #' . $inquiry->id . ' взята в работу!</b>',
            Inquiry::STATUS_CONFIRMED => '✅ <b>Бронирование по заявке #' . $inquiry->id . ' подтверждено!</b>',
            Inquiry::STATUS_CLOSED => '🔒 <b>Заявка #' . $inquiry->id . ' закрыта.</b>',
            default => '🔔 <b>Статус заявки #' . $inquiry->id . ' обновлён</b>',
        };

        $detail = match ($status) {
            Inquiry::STATUS_IN_PROGRESS => 'Наш гид уже проверяет детали и скоро свяжется с вами в этом чате или по указанному контакту.',
            Inquiry::STATUS_CONFIRMED => 'Мы закрепили ваше место и ждём вас в солнечной Грузии! Если появятся вопросы перед выездом — просто напишите нам.',
            Inquiry::STATUS_CLOSED => 'Спасибо за обращение! Будем рады видеть вас на наших маршрутах по Грузии в любое время.',
            default => 'Текущий статус: ' . $this->escape(Inquiry::STATUS_LABELS[$status] ?? $status),
        };

        $summary = [];
        if ($inquiry->tour !== null) {
            $summary[] = '🗺 <b>Тур:</b> ' . $this->escape((string) $inquiry->tour->title);
        }
        if (filled($inquiry->preferred_date)) {
            $summary[] = '📅 <b>Дата:</b> ' . $this->escape((string) $inquiry->preferred_date);
        }
        if ($inquiry->guests_count !== null) {
            $summary[] = '👥 <b>Гостей:</b> ' . $inquiry->guests_count;
        }

        $lines = [
            $headline,
            '━━━━━━━━━━━━━━━━━━',
        ];

        if ($summary !== []) {
            $lines[] = '<blockquote>' . implode("\n", $summary) . '</blockquote>';
            $lines[] = '';
        }

        $lines[] = $detail;

        $this->client->sendMessage(
            $touristChatId,
            implode("\n", $lines),
            [
                'inline_keyboard' => [
                    [['text' => '🗺 Посмотреть туры', 'callback_data' => 'tours:cat:all']],
                    [['text' => '🏠 Главное меню', 'callback_data' => 'menu:main']],
                ],
            ],
        );
    }

    public function formatInquiryMessage(Inquiry $inquiry): string
    {
        $inquiry->loadMissing('tour:id,title,price,currency,price_type,vehicle_options');

        $statusLabel = Inquiry::STATUS_LABELS[$inquiry->status] ?? $inquiry->status;
        $statusEmoji = match ($inquiry->status) {
            Inquiry::STATUS_IN_PROGRESS => '⏳',
            Inquiry::STATUS_CONFIRMED => '✅',
            Inquiry::STATUS_CLOSED => '🔒',
            default => '🆕',
        };

        $cardLines = [
            '👤 <b>Имя:</b> ' . $this->escape((string) $inquiry->name),
            '📞 <b>Контакт:</b> <code>' . $this->escape((string) $inquiry->contact_info) . '</code>',
        ];

        if ($inquiry->tour !== null) {
            $cardLines[] = '🗺 <b>Тур:</b> ' . $this->escape((string) $inquiry->tour->title);
        }

        if (filled($inquiry->preferred_date)) {
            $cardLines[] = '📅 <b>Дата:</b> ' . $this->escape((string) $inquiry->preferred_date);
        }

        if ($inquiry->guests_count !== null) {
            $cardLines[] = '👥 <b>Гостей:</b> ' . $inquiry->guests_count;
            if ($inquiry->tour !== null && ! $inquiry->tour->vehicle_options && $inquiry->tour->price > 0) {
                $total = $inquiry->tour->estimatedTotal((int) $inquiry->guests_count);
                $currency = $this->escape((string) ($inquiry->tour->currency ?: '₾'));
                $cardLines[] = "💰 <b>Оценка суммы:</b> ~{$currency}{$total}";
            }
        }

        if (filled($inquiry->preferred_channel)) {
            $cardLines[] = '💬 <b>Канал:</b> ' . $this->escape((string) $inquiry->preferred_channel);
        }

        if (filled($inquiry->message)) {
            $cardLines[] = '📝 <b>Сообщение:</b> ' . $this->escape((string) $inquiry->message);
        }

        $lines = [
            "🔔 <b>Заявка #{$inquiry->id}</b>  ·  {$statusEmoji} <b>" . $this->escape($statusLabel) . '</b>',
            '━━━━━━━━━━━━━━━━━━',
            '<blockquote>' . implode("\n", $cardLines) . '</blockquote>',
        ];

        if ($inquiry->created_at !== null) {
            $sourceLabel = Inquiry::SOURCE_LABELS[$inquiry->source ?? Inquiry::SOURCE_WEBSITE] ?? 'Сайт';
            $lines[] = '🕒 <i>' . $inquiry->created_at->format('d.m.Y H:i') . ' · ' . $this->escape($sourceLabel) . '</i>';
        }

        return implode("\n", $lines);
    }

    /**
     * @return array<string, mixed>
     */
    public function buildAdminStatusKeyboard(Inquiry $inquiry): array
    {
        return [
            'inline_keyboard' => [
                [
                    [
                        'text' => ($inquiry->status === Inquiry::STATUS_IN_PROGRESS ? '• ' : '') . '⏳ В работу',
                        'callback_data' => "adm:st:{$inquiry->id}:" . Inquiry::STATUS_IN_PROGRESS,
                    ],
                    [
                        'text' => ($inquiry->status === Inquiry::STATUS_CONFIRMED ? '• ' : '') . '✅ Подтвердить',
                        'callback_data' => "adm:st:{$inquiry->id}:" . Inquiry::STATUS_CONFIRMED,
                    ],
                ],
                [
                    [
                        'text' => ($inquiry->status === Inquiry::STATUS_CLOSED ? '• ' : '') . '🔒 Закрыть',
                        'callback_data' => "adm:st:{$inquiry->id}:" . Inquiry::STATUS_CLOSED,
                    ],
                ],
            ],
        ];
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
