<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('site_name')->default('GeoTours');
            $table->string('site_tagline')->default('Georgia Travel');

            // Hero
            $table->string('hero_title');
            $table->text('hero_subtitle');
            $table->string('hero_image')->nullable();

            // About Page
            $table->string('about_badge')->nullable();
            $table->string('about_title');
            $table->text('about_subtitle')->nullable();
            $table->longText('about_story')->nullable();
            $table->text('about_quote')->nullable();
            $table->string('about_quote_author')->nullable();
            $table->json('about_images')->nullable();
            $table->json('about_stats')->nullable();
            $table->json('team_members')->nullable();

            // Contacts & Map
            $table->string('phone');
            $table->string('email');
            $table->string('booking_email')->nullable();
            $table->string('address');
            $table->text('address_landmark')->nullable();
            $table->string('working_hours')->nullable();
            $table->text('legal_info')->nullable();
            $table->string('map_lat')->nullable();
            $table->string('map_lng')->nullable();
            $table->text('map_embed_url')->nullable();

            // Messengers
            $table->string('whatsapp_number');
            $table->string('whatsapp_url');
            $table->string('telegram_username');
            $table->string('telegram_url');

            // Default SEO
            $table->string('default_meta_title')->nullable();
            $table->text('default_meta_description')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
