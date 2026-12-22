<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->string('ga_measurement_id')->nullable()->after('default_meta_description');
            $table->string('yandex_metrika_id')->nullable()->after('ga_measurement_id');
            $table->string('google_site_verification')->nullable()->after('yandex_metrika_id');
            $table->string('yandex_verification')->nullable()->after('google_site_verification');
            $table->string('telegram_bot_token')->nullable()->after('yandex_verification');
            $table->string('telegram_chat_id')->nullable()->after('telegram_bot_token');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table): void {
            $table->dropColumn([
                'ga_measurement_id',
                'yandex_metrika_id',
                'google_site_verification',
                'yandex_verification',
                'telegram_bot_token',
                'telegram_chat_id',
            ]);
        });
    }
};
