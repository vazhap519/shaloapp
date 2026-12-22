<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('region')->nullable()->after('category');
            $table->string('difficulty_level')->nullable()->after('group_size');
            $table->json('highlights')->nullable()->after('short_description');
            $table->string('image_alt')->nullable()->after('main_image');
            $table->json('seo_keywords')->nullable()->after('meta_description');
            $table->string('og_title')->nullable()->after('seo_keywords');
            $table->text('og_description')->nullable()->after('og_title');
            $table->string('canonical_url')->nullable()->after('og_description');
            $table->string('robots', 64)->default('index, follow')->after('canonical_url');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn([
                'region',
                'difficulty_level',
                'highlights',
                'image_alt',
                'seo_keywords',
                'og_title',
                'og_description',
                'canonical_url',
                'robots',
            ]);
        });
    }
};
