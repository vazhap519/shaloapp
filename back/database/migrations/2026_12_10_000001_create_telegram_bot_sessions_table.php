<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telegram_bot_sessions', function (Blueprint $table): void {
            $table->id();
            $table->string('chat_id', 64)->unique();
            $table->string('username', 100)->nullable();
            $table->string('first_name', 120)->nullable();
            $table->string('step', 64)->default('idle');
            $table->json('payload')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('telegram_bot_sessions');
    }
};
