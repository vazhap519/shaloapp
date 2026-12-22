<?php

namespace Database\Seeders;

use App\Models\Review;
use App\Models\Tour;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        if (Review::query()->count() > 0) {
            return;
        }

        $kazbegi = Tour::query()->where('slug', 'voenno-gruzinskaya-doroga-i-kazbegi')->first();
        $kakheti = Tour::query()->where('slug', 'serdce-kahetii-vinnyj-tur-signahi')->first();
        $svaneti = Tour::query()->where('slug', 'magiya-svanetii-bashni-i-ledniki')->first();

        $reviews = [
            [
                'tour_id' => $kazbegi?->id,
                'author_name' => 'Елена и Сергей Морозовы',
                'author_meta' => 'Москва • Май 2025',
                'author_avatar' => 'reviews/review-1.jpg',
                'rating' => 5,
                'text' => 'Ездили в Казбеги с гидом Георгием. Это был лучший экскурсионный день за все наши путешествия! Невероятный комфорт в машине, аккуратнейшее вождение по серпантинам, а обед в семейном доме в Пасанаури — просто восторг!',
                'is_verified' => true,
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'tour_id' => $kakheti?->id,
                'author_name' => 'Алексей Романов',
                'author_meta' => 'Санкт-Петербург • Сентябрь 2025',
                'author_avatar' => 'reviews/review-2.jpg',
                'rating' => 5,
                'text' => 'Винный тур в Кахетию превзошел все ожидания. Побывали на маленькой домашней винодельне, где хозяин лично открывал 10-летний квеври. Нас научили печь шоти и правильно говорить грузинские тосты. Рекомендую GeoTours от души!',
                'is_verified' => true,
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'tour_id' => $svaneti?->id,
                'author_name' => 'Анна и Виктория',
                'author_meta' => 'Алматы • Июль 2025',
                'author_avatar' => 'reviews/review-3.jpg',
                'rating' => 5,
                'text' => 'Были в 4-дневном туре по Сванетии. Виды башен Ушгули и ледников взрывают мозг! Организация безупречная: отели чистые и уютные, машина новая, гид Нино — золотой человек. Обязательно вернемся осенью.',
                'is_verified' => true,
                'is_active' => true,
                'sort_order' => 3,
            ],
            [
                'tour_id' => $kazbegi?->id,
                'author_name' => 'Александр Смирнов',
                'author_meta' => 'Вильнюс • Апрель 2025',
                'author_avatar' => null,
                'rating' => 5,
                'text' => 'Очень комфортный микроавтобус, плавное вождение на серпантине и ни капли спешки. На каждой смотровой давали достаточно времени погулять и сделать фото без толпы. Дети в восторге от подъема на джипах 4x4 к Гергети!',
                'is_verified' => true,
                'is_active' => true,
                'sort_order' => 4,
            ],
        ];

        $disk = Storage::disk('public');

        foreach ($reviews as $reviewData) {
            $avatarPath = $reviewData['author_avatar'];
            $review = Review::query()->create($reviewData);

            if ($avatarPath !== null && $disk->exists($avatarPath)) {
                $review->addMedia($disk->path($avatarPath))
                    ->preservingOriginal()
                    ->toMediaCollection('author_avatar');
            }
        }
    }
}
