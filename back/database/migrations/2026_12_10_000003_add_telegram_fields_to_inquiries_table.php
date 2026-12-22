<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('telegram_chat_id', 64)->nullable()->after('preferred_channel');
            $table->string('source', 32)->default('website')->after('telegram_chat_id');
        });
    }

    public function down(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->dropColumn(['telegram_chat_id', 'source']);
        });
    }
};
