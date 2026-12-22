<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

final class FrontendRevalidator
{
    public static function revalidate(): void
    {
        ApiCache::flush();

        if (app()->runningInConsole()) {
            return;
        }

        $frontendUrl = rtrim((string) env('FRONTEND_URL', 'http://localhost:3000'), '/');
        if ($frontendUrl === '') {
            return;
        }

        try {
            Http::timeout(1.5)->post($frontendUrl . '/api/revalidate', [
                'secret' => (string) env('REVALIDATE_SECRET', 'geotours-revalidate'),
            ]);
        } catch (\Throwable) {
            // Silently ignore if frontend server is unreachable during admin edit
        }
    }
}
