<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->string('site_logo')->nullable()->after('site_tagline');
            $table->text('footer_description')->nullable()->after('site_logo');
            $table->string('hero_badge')->nullable()->after('footer_description');
            $table->json('hero_trust_badges')->nullable()->after('hero_image');
            $table->json('home_advantages')->nullable()->after('hero_trust_badges');
            $table->string('lead_magnet_badge')->nullable()->after('home_advantages');
            $table->string('lead_magnet_title')->nullable()->after('lead_magnet_badge');
            $table->text('lead_magnet_subtitle')->nullable()->after('lead_magnet_title');
            $table->json('lead_magnet_bullets')->nullable()->after('lead_magnet_subtitle');
            $table->json('about_values')->nullable()->after('team_members');
            $table->json('about_process_steps')->nullable()->after('about_values');
            $table->string('about_cta_badge')->nullable()->after('about_process_steps');
            $table->string('about_cta_title')->nullable()->after('about_cta_badge');
            $table->text('about_cta_subtitle')->nullable()->after('about_cta_title');
            $table->json('contacts_gallery')->nullable()->after('map_embed_url');
        });
    }

    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'site_logo',
                'footer_description',
                'hero_badge',
                'hero_trust_badges',
                'home_advantages',
                'lead_magnet_badge',
                'lead_magnet_title',
                'lead_magnet_subtitle',
                'lead_magnet_bullets',
                'about_values',
                'about_process_steps',
                'about_cta_badge',
                'about_cta_title',
                'about_cta_subtitle',
                'contacts_gallery',
            ]);
        });
    }
};
