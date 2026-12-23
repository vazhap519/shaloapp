<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tours', function (Blueprint $table): void {
            $table->json('available_dates')->nullable();
        });
        Schema::table('inquiries', function (Blueprint $table): void {
            $table->string('confirmation_email')->nullable();
            $table->char('request_key', 64)->nullable()->unique();
            $table->json('status_history')->nullable();
        });

        // Only replace the original example values. Preserve custom admin edits.
        foreach ([
            'phone' => ['+995 555 123 456', '+995 557 994 909'],
            'whatsapp_number' => ['995555123456', '995557994909'],
            'whatsapp_url' => ['https://wa.me/995555123456', 'https://wa.me/995557994909'],
            'email' => ['info@geotours.ge', 'shalvatsikarishvili8@gmail.com'],
            'booking_email' => ['booking@geotours.ge', 'shalvatsikarishvili8@gmail.com'],
        ] as $column => [$old, $new]) {
            DB::table('settings')->where('id', 1)->where($column, $old)->update([$column => $new]);
        }
    }

    public function down(): void
    {
        throw new RuntimeException('Keep booking data when rolling back application code.');
    }
};
