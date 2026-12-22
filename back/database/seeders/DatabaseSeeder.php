<?php

namespace Database\Seeders;

use App\Models\Inquiry;
use App\Models\Tour;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SettingSeeder::class,
            TourSeeder::class,
            ReviewSeeder::class,
            FaqSeeder::class,
            VideoSeeder::class,
            PostSeeder::class,
        ]);

        if (Inquiry::query()->count() === 0) {
            $kazbegiTour = Tour::query()->where('slug', 'voenno-gruzinskaya-doroga-i-kazbegi')->first();

            Inquiry::query()->create([
                'name' => 'Михаил Соколов',
                'contact_info' => '+7 (916) 555-43-21',
                'tour_id' => $kazbegiTour?->id,
                'message' => 'Здравствуйте! Планируем поездку вдвоем 15 мая. Подскажите, есть ли свободные места в мини-группе?',
                'preferred_channel' => 'whatsapp',
                'preferred_date' => '2026-05-15',
                'guests_count' => 2,
                'status' => Inquiry::STATUS_NEW,
            ]);
        }
    }
}
