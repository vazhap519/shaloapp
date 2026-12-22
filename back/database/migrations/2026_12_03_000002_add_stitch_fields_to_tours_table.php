<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->string('secondary_badge', 80)->nullable()->after('badge');
            $table->string('price_secondary', 64)->nullable()->after('currency');
            $table->string('video_url')->nullable()->after('image_alt');
            $table->string('route_distance', 80)->nullable()->after('route_summary');
            $table->string('route_elevation', 140)->nullable()->after('route_distance');
            $table->string('transport_type', 80)->nullable()->after('route_elevation');
            $table->text('map_embed_url')->nullable()->after('transport_type');
            $table->string('guide_name', 120)->nullable()->after('start_location');
            $table->string('guide_role', 160)->nullable()->after('guide_name');
        });
    }

    public function down(): void
    {
        Schema::table('tours', function (Blueprint $table) {
            $table->dropColumn([
                'secondary_badge',
                'price_secondary',
                'video_url',
                'route_distance',
                'route_elevation',
                'transport_type',
                'map_embed_url',
                'guide_name',
                'guide_role',
            ]);
        });
    }
};
