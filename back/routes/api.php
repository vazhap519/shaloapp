<?php

use App\Http\Controllers\Api\V1\FaqController;
use App\Http\Controllers\Api\V1\InquiryController;
use App\Http\Controllers\Api\V1\PostController;
use App\Http\Controllers\Api\V1\ReviewController;
use App\Http\Controllers\Api\V1\SettingController;
use App\Http\Controllers\Api\V1\TelegramWebhookController;
use App\Http\Controllers\Api\V1\TourController;
use App\Http\Controllers\Api\V1\VideoController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/tours', [TourController::class, 'index'])->name('api.v1.tours.index');
    Route::get('/tours/{slug}', [TourController::class, 'show'])->name('api.v1.tours.show');
    Route::get('/settings', [SettingController::class, 'show'])->name('api.v1.settings.show');
    Route::get('/reviews', [ReviewController::class, 'index'])->name('api.v1.reviews.index');
    Route::get('/faqs', [FaqController::class, 'index'])->name('api.v1.faqs.index');
    Route::get('/videos', [VideoController::class, 'index'])->name('api.v1.videos.index');
    Route::get('/posts', [PostController::class, 'index'])->name('api.v1.posts.index');
    Route::get('/posts/{slug}', [PostController::class, 'show'])->name('api.v1.posts.show');
    Route::post('/inquiries', [InquiryController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('api.v1.inquiries.store');
    Route::post('/telegram/webhook', TelegramWebhookController::class)
        ->middleware('throttle:120,1')
        ->name('api.v1.telegram.webhook');
});
