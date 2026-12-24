<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('vehicle_type', 80)->nullable();
            $table->unsignedSmallInteger('day_count')->nullable();
            $table->decimal('daily_price', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn(['vehicle_type', 'day_count', 'daily_price']);
        });
    }
};
