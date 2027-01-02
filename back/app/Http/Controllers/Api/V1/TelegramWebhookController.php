<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Telegram\TelegramApiClient;
use App\Services\Telegram\TelegramBotService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TelegramWebhookController extends Controller
{
    public function __invoke(
        Request $request,
        TelegramApiClient $client,
        TelegramBotService $bot,
    ): JsonResponse {
        abort_unless(config('services.telegram.enabled'), 404);

        $expectedSecret = $client->getWebhookSecret();

        $providedSecret = (string) $request->header('X-Telegram-Bot-Api-Secret-Token', '');
        if ($expectedSecret === '' || ! hash_equals($expectedSecret, $providedSecret)) {
            return response()->json(['message' => 'Forbidden'], 403);
        }

        try {
            $bot->handleUpdate($request->all());
        } catch (\Throwable $exception) {
            report($exception);
        }

        return response()->json(['ok' => true]);
    }
}
