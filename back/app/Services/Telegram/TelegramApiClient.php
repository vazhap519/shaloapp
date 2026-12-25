<?php

namespace App\Services\Telegram;

use App\Models\Setting;
use Illuminate\Support\Facades\Http;

final class TelegramApiClient
{
    public function getToken(): string
    {
        if (! config('services.telegram.enabled')) {
            return '';
        }

        $setting = $this->readSettings();
        $token = trim((string) ($setting?->telegram_bot_token ?? ''));

        if ($token === '') {
            $token = trim((string) config('services.telegram.bot_token', ''));
        }

        return $token;
    }

    public function getAdminChatId(): string
    {
        $setting = $this->readSettings();
        $chatId = trim((string) ($setting?->telegram_chat_id ?? ''));

        if ($chatId === '') {
            $chatId = trim((string) config('services.telegram.chat_id', ''));
        }

        return $chatId;
    }

    public function getWebhookSecret(): string
    {
        $setting = $this->readSettings();
        $secret = trim((string) ($setting?->telegram_webhook_secret ?? ''));

        if ($secret === '') {
            $secret = trim((string) config('services.telegram.webhook_secret', ''));
        }

        return $secret;
    }

    public function isConfigured(): bool
    {
        return $this->getToken() !== '';
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array<string, mixed>|null
     */
    public function sendMessage(
        string $chatId,
        string $text,
        ?array $replyMarkup = null,
        string $parseMode = 'HTML'
    ): ?array {
        $payload = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->postJson('sendMessage', $payload);
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array<string, mixed>|null
     */
    public function sendPhoto(
        string $chatId,
        ?string $localPath,
        ?string $photoUrl,
        string $caption,
        ?array $replyMarkup = null,
        string $parseMode = 'HTML'
    ): ?array {
        $token = $this->getToken();
        if ($token === '') {
            return null;
        }

        if ($localPath !== null && $localPath !== '' && is_file($localPath) && is_readable($localPath)) {
            $contents = @file_get_contents($localPath);
            if ($contents !== false) {
                $fields = [
                    'chat_id' => $chatId,
                    'caption' => $caption,
                    'parse_mode' => $parseMode,
                ];

                if ($replyMarkup !== null) {
                    $encoded = json_encode($replyMarkup, JSON_UNESCAPED_UNICODE);
                    if ($encoded !== false) {
                        $fields['reply_markup'] = $encoded;
                    }
                }

                try {
                    $response = Http::timeout(15)
                        ->attach('photo', $contents, basename($localPath))
                        ->post($this->endpoint('sendPhoto', $token), $fields);

                    if ($response->successful()) {
                        /** @var array<string, mixed> $json */
                        $json = $response->json() ?? [];
                        if (($json['ok'] ?? false) === true) {
                            return $json;
                        }
                    }
                } catch (\Throwable) {
                    // Fall back cleanly to text message below
                }
            }
        }

        if ($this->isPublicHttpsUrl($photoUrl)) {
            $payload = [
                'chat_id' => $chatId,
                'photo' => $photoUrl,
                'caption' => $caption,
                'parse_mode' => $parseMode,
            ];

            if ($replyMarkup !== null) {
                $payload['reply_markup'] = $replyMarkup;
            }

            $res = $this->postJson('sendPhoto', $payload);
            if ($res !== null && ($res['ok'] ?? false) === true) {
                return $res;
            }
        }

        return $this->sendMessage($chatId, $caption, $replyMarkup, $parseMode);
    }

    /**
     * @param  array<int, array{local_path: ?string, url: ?string, caption?: ?string}>  $items
     * @return array<string, mixed>|null
     */
    public function sendMediaGroup(string $chatId, array $items): ?array
    {
        $token = $this->getToken();
        if ($token === '' || $items === []) {
            return null;
        }

        $slice = array_slice($items, 0, 10);
        if (count($slice) === 1) {
            $single = $slice[0];

            return $this->sendPhoto(
                $chatId,
                $single['local_path'] ?? null,
                $single['url'] ?? null,
                (string) ($single['caption'] ?? ''),
            );
        }

        $mediaEntries = [];
        $attachments = [];

        foreach ($slice as $index => $item) {
            $localPath = $item['local_path'] ?? null;
            $url = $item['url'] ?? null;
            $caption = isset($item['caption']) && $item['caption'] !== '' ? (string) $item['caption'] : null;

            $mediaField = null;
            if ($localPath !== null && $localPath !== '' && is_file($localPath) && is_readable($localPath)) {
                $contents = @file_get_contents($localPath);
                if ($contents !== false) {
                    $attachName = 'photo' . $index;
                    $attachments[] = [
                        'name' => $attachName,
                        'contents' => $contents,
                        'filename' => basename($localPath),
                    ];
                    $mediaField = "attach://{$attachName}";
                }
            }

            if ($mediaField === null && $this->isPublicHttpsUrl($url)) {
                $mediaField = (string) $url;
            }

            if ($mediaField === null) {
                continue;
            }

            $entry = [
                'type' => 'photo',
                'media' => $mediaField,
            ];

            if ($caption !== null && $mediaEntries === []) {
                $entry['caption'] = $caption;
                $entry['parse_mode'] = 'HTML';
            }

            $mediaEntries[] = $entry;
        }

        if ($mediaEntries === []) {
            return null;
        }

        if (count($mediaEntries) === 1) {
            $firstItem = $slice[0];

            return $this->sendPhoto(
                $chatId,
                $firstItem['local_path'] ?? null,
                $firstItem['url'] ?? null,
                (string) ($firstItem['caption'] ?? ''),
            );
        }

        $encodedMedia = json_encode($mediaEntries, JSON_UNESCAPED_UNICODE);
        if ($encodedMedia === false) {
            return null;
        }

        try {
            if ($attachments !== []) {
                $pending = Http::timeout(20);
                foreach ($attachments as $attachment) {
                    $pending = $pending->attach(
                        $attachment['name'],
                        $attachment['contents'],
                        $attachment['filename'],
                    );
                }

                $response = $pending->post($this->endpoint('sendMediaGroup', $token), [
                    'chat_id' => $chatId,
                    'media' => $encodedMedia,
                ]);
            } else {
                $response = Http::timeout(20)
                    ->asJson()
                    ->post($this->endpoint('sendMediaGroup', $token), [
                        'chat_id' => $chatId,
                        'media' => $mediaEntries,
                    ]);
            }

            /** @var array<string, mixed>|null $json */
            $json = $response->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  array<string, mixed>|null  $replyMarkup
     * @return array<string, mixed>|null
     */
    public function editMessageText(
        string $chatId,
        int $messageId,
        string $text,
        ?array $replyMarkup = null,
        string $parseMode = 'HTML'
    ): ?array {
        $payload = [
            'chat_id' => $chatId,
            'message_id' => $messageId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'disable_web_page_preview' => true,
        ];

        if ($replyMarkup !== null) {
            $payload['reply_markup'] = $replyMarkup;
        }

        return $this->postJson('editMessageText', $payload);
    }

    public function answerCallbackQuery(
        string $callbackQueryId,
        ?string $text = null,
        bool $showAlert = false
    ): void {
        $payload = [
            'callback_query_id' => $callbackQueryId,
            'show_alert' => $showAlert,
        ];

        if ($text !== null && $text !== '') {
            $payload['text'] = $text;
        }

        $this->postJson('answerCallbackQuery', $payload, timeout: 4);
    }

    /**
     * @return array<string, mixed>
     */
    public function getUpdates(int $offset = 0, int $timeout = 25): array
    {
        return $this->postJson('getUpdates', [
            'offset' => $offset,
            'timeout' => $timeout,
            'allowed_updates' => ['message', 'callback_query'],
        ], timeout: $timeout + 10) ?? ['ok' => false, 'result' => []];
    }

    /**
     * @return array<string, mixed>
     */
    public function setWebhook(string $url, ?string $secretToken = null): array
    {
        $payload = [
            'url' => $url,
            'allowed_updates' => ['message', 'callback_query'],
        ];

        if ($secretToken !== null && $secretToken !== '') {
            $payload['secret_token'] = $secretToken;
        }

        return $this->postJson('setWebhook', $payload, timeout: 10) ?? ['ok' => false];
    }

    /**
     * @return array<string, mixed>
     */
    public function deleteWebhook(bool $dropPendingUpdates = false): array
    {
        return $this->postJson('deleteWebhook', [
            'drop_pending_updates' => $dropPendingUpdates,
        ], timeout: 10) ?? ['ok' => false];
    }

    /**
     * @param  array<int, array{command: string, description: string}>  $commands
     * @return array<string, mixed>
     */
    public function setMyCommands(array $commands): array
    {
        return $this->postJson('setMyCommands', [
            'commands' => $commands,
        ], timeout: 10) ?? ['ok' => false];
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getMe(): ?array
    {
        return $this->postJson('getMe', [], timeout: 10);
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function postJson(string $method, array $payload, int $timeout = 8): ?array
    {
        $token = $this->getToken();
        if ($token === '') {
            return null;
        }

        try {
            $response = Http::timeout($timeout)
                ->asJson()
                ->post($this->endpoint($method, $token), $payload);

            /** @var array<string, mixed>|null $json */
            $json = $response->json();

            return is_array($json) ? $json : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function endpoint(string $method, string $token): string
    {
        return "https://api.telegram.org/bot{$token}/{$method}";
    }

    private function isPublicHttpsUrl(?string $url): bool
    {
        if ($url === null || $url === '') {
            return false;
        }

        $parsed = parse_url($url);
        if (! is_array($parsed)) {
            return false;
        }

        $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
        $host = strtolower((string) ($parsed['host'] ?? ''));

        if ($scheme !== 'https' || $host === '') {
            return false;
        }

        return ! in_array($host, ['localhost', '127.0.0.1', '::1'], true);
    }

    private function readSettings(): ?Setting
    {
        try {
            return Setting::query()->first([
                'telegram_bot_token',
                'telegram_chat_id',
                'telegram_webhook_secret',
            ]);
        } catch (\Throwable) {
            return null;
        }
    }
}
