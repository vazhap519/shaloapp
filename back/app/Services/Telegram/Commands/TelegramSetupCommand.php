<?php

namespace App\Services\Telegram\Commands;

use App\Services\Telegram\TelegramApiClient;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Console\Command;

class TelegramSetupCommand extends Command
{
    protected $signature = 'telegram:setup
        {--webhook= : Public HTTPS URL for Telegram Webhook (e.g. https://api.yourdomain.com/api/v1/telegram/webhook)}
        {--delete-webhook : Delete an existing webhook (switch back to polling mode)}';

    protected $description = 'Register Telegram bot commands and optionally configure or remove the webhook';

    public function handle(TelegramApiClient $client): int
    {
        if (! $client->isConfigured()) {
            $this->error('Telegram Bot Token не настроен. Укажите его в /admin -> «Настройки сайта» -> «Аналитика» или в .env (TELEGRAM_BOT_TOKEN).');

            return self::FAILURE;
        }

        $me = $client->getMe();
        if ($me === null || ($me['ok'] ?? false) !== true) {
            $this->error('Не удалось проверить токен через getMe(). Проверьте Telegram Bot Token.');

            return self::FAILURE;
        }

        $username = (string) ($me['result']['username'] ?? 'bot');
        $this->info("Подключён бот: @{$username}");

        $commandsRes = $client->setMyCommands(TelegramBotService::BOT_COMMANDS);
        if (($commandsRes['ok'] ?? false) === true) {
            $this->info('Команды бота (/start, /tours, /book, /faq, /contacts, /cancel) зарегистрированы.');
        } else {
            $this->warn('Не удалось зарегистрировать список команд.');
        }

        $webhookUrl = trim((string) ($this->option('webhook') ?? ''));
        $deleteWebhook = (bool) $this->option('delete-webhook');

        if ($webhookUrl !== '') {
            if (! str_starts_with(strtolower($webhookUrl), 'https://')) {
                $this->error('Telegram Webhook требует публичный HTTPS URL.');

                return self::FAILURE;
            }

            $secret = $client->getWebhookSecret();
            if ($secret === '') {
                $this->error('Configure TELEGRAM_WEBHOOK_SECRET before enabling the webhook.');

                return self::FAILURE;
            }
            $res = $client->setWebhook($webhookUrl, $secret);
            if (($res['ok'] ?? false) === true) {
                $this->info("Webhook успешно установлен: {$webhookUrl}");
            } else {
                $description = (string) ($res['description'] ?? 'Unknown error');
                $this->error("Не удалось установить Webhook: {$description}");

                return self::FAILURE;
            }
        } elseif ($deleteWebhook) {
            $res = $client->deleteWebhook(false);
            if (($res['ok'] ?? false) === true) {
                $this->info('Webhook удалён. Можно запускать php artisan telegram:poll.');
            } else {
                $this->warn('Не удалось удалить Webhook.');
            }
        }

        return self::SUCCESS;
    }
}
