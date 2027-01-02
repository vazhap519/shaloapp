<?php

namespace App\Services\Telegram\Commands;

use App\Services\Telegram\TelegramApiClient;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Console\Command;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll';

    protected $description = 'Run the GeoTours Telegram bot in long-polling mode (ideal for local development)';

    public function handle(TelegramApiClient $client, TelegramBotService $bot): int
    {
        if (! $client->isConfigured()) {
            $this->error('Telegram Bot Token не настроен. Укажите его в /admin -> «Настройки сайта» -> «Аналитика» или в .env (TELEGRAM_BOT_TOKEN).');

            return self::FAILURE;
        }

        $me = $client->getMe();
        if ($me === null || ($me['ok'] ?? false) !== true) {
            $this->error('Не удалось подключиться к Telegram Bot API. Проверьте правильность токена.');

            return self::FAILURE;
        }

        $username = (string) ($me['result']['username'] ?? 'bot');
        $client->deleteWebhook(false);
        $client->setMyCommands(TelegramBotService::BOT_COMMANDS);

        $this->info("GeoTours Telegram Bot запущен (@{$username}). Нажмите Ctrl+C для остановки.");

        $offset = 0;

        while (true) {
            $response = $client->getUpdates($offset, 25);

            if (($response['ok'] ?? false) !== true) {
                $this->warn('Ошибка getUpdates — повтор через 3 секунды...');
                sleep(3);
                continue;
            }

            /** @var array<int, array<string, mixed>> $updates */
            $updates = is_array($response['result'] ?? null) ? $response['result'] : [];

            foreach ($updates as $update) {
                $updateId = (int) ($update['update_id'] ?? 0);
                if ($updateId >= $offset) {
                    $offset = $updateId + 1;
                }

                try {
                    $bot->handleUpdate($update);
                } catch (\Throwable $exception) {
                    report($exception);
                    $this->warn('Ошибка обработки update #' . $updateId . ': ' . $exception->getMessage());
                }
            }
        }
    }
}
