<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('contact_info');
            $table->foreignId('tour_id')->nullable()->constrained('tours')->nullOnDelete();
            $table->text('message')->nullable();
            $table->string('status', 32)->default('new')->index();
            $table->string('preferred_channel', 32)->nullable();
            $table->string('preferred_date', 64)->nullable();
            $table->unsignedSmallInteger('guests_count')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiries');
    }
};
