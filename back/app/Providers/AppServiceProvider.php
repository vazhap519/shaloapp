<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Keep pending uploads and Livewire metadata outside the public media volume.
        config(['livewire.temporary_file_upload.disk' => 'local']);

        if ($this->app->runningInConsole() && config('services.telegram.enabled')) {
            $this->commands([
                \App\Services\Telegram\Commands\TelegramPollCommand::class,
                \App\Services\Telegram\Commands\TelegramSetupCommand::class,
            ]);
        }
    }
}
