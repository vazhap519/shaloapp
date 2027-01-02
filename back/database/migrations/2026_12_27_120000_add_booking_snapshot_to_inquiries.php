<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('vehicle_name', 120)->nullable();
            $table->unsignedSmallInteger('vehicle_capacity')->nullable();
            $table->string('price_type', 32)->nullable();
            $table->decimal('unit_price', 12, 2)->nullable();
            $table->decimal('total_price', 12, 2)->nullable();
            $table->string('currency', 16)->nullable();
            $table->unsignedSmallInteger('day_count')->nullable();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Preserve historical booking prices when rolling back application code.');
    }
};
