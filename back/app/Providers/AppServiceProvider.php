<?php

namespace App\Providers;

use App\Models\Tour;
use App\Services\ApiCache;
use App\Services\FrontendRevalidator;
use App\Services\Telegram\Commands\TelegramPollCommand;
use App\Services\Telegram\Commands\TelegramSetupCommand;
use Illuminate\Support\ServiceProvider;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

use function Illuminate\Support\defer;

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

        // A media-only edit need not save the parent tour. Refresh after commit,
        // and notify Next once even when an upload creates multiple conversions.
        $refreshTour = static function (Media $media): void {
            if ($media->model_type !== (new Tour)->getMorphClass()) {
                return;
            }

            $media->getConnection()->afterCommit(static function (): void {
                ApiCache::flush();
                if (! app()->runningInConsole()) {
                    defer(FrontendRevalidator::revalidate(...), 'tour-media-revalidation');
                }
            });
        };
        Media::saved($refreshTour);
        Media::deleted($refreshTour);

        if ($this->app->runningInConsole() && config('services.telegram.enabled')) {
            $this->commands([
                TelegramPollCommand::class,
                TelegramSetupCommand::class,
            ]);
        }
    }
}
