<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tours', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('category')->default('mountain')->index();
            $table->string('badge')->nullable();
            $table->string('route_summary')->nullable();
            $table->string('group_size')->nullable();
            $table->string('start_location')->nullable();
            $table->decimal('rating', 3, 2)->default(4.95);
            $table->unsignedInteger('reviews_count')->default(0);
            $table->text('short_description');
            $table->longText('full_description');
            $table->string('duration_days');
            $table->decimal('price', 10, 2);
            $table->string('currency', 10)->default('$');
            $table->string('main_image')->nullable();
            $table->json('gallery')->nullable();
            $table->json('itinerary')->nullable();
            $table->json('included')->nullable();
            $table->json('excluded')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->integer('sort_order')->default(0)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tours');
    }
};
