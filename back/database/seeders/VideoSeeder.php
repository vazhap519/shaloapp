<?php

namespace Database\Seeders;

use App\Models\Tour;
use App\Models\Video;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class VideoSeeder extends Seeder
{
    public function run(): void
    {
        if (Video::query()->count() > 0) {
            return;
        }

        $kazbegi = Tour::query()->where('slug', 'voenno-gruzinskaya-doroga-i-kazbegi')->first();
        $kakheti = Tour::query()->where('slug', 'serdce-kahetii-vinnyj-tur-signahi')->first();
        $svaneti = Tour::query()->where('slug', 'magiya-svanetii-bashni-i-ledniki')->first();

        $videos = [
            [
                'tour_id' => $kazbegi?->id,
                'title' => 'Военно-Грузинская дорога и рассвет у Гергети (4x4)',
                'description' => 'Атмосфера утреннего подъема к Троицкой церкви на высоте 2170 м на фоне заснеженной вершины Казбека.',
                'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ',
                'duration_label' => '02:15',
                'thumbnail_path' => 'tours/kazbegi-main.jpg',
                'is_active' => true,
                'sort_order' => 1,
            ],
            [
                'tour_id' => $kakheti?->id,
                'title' => 'Открытие 10-летнего квеври в семейном марани Кахетии',
                'description' => 'Традиционная дегустация янтарных вин, горячий хлеб шоти из глиняной печи тонэ и тосты Алазанской долины.',
                'video_url' => 'https://www.youtube.com/watch?v=LXb3EKWsInQ',
                'duration_label' => '01:48',
                'thumbnail_path' => 'tours/kakheti-main.jpg',
                'is_active' => true,
                'sort_order' => 2,
            ],
            [
                'tour_id' => $svaneti?->id,
                'title' => 'Сванетия с высоты: башни Ушгули и ледник Шхара',
                'description' => 'Кадры нашей 4-дневной экспедиции в край тысячи средневековых башен и альпийских лугов.',
                'video_url' => 'https://www.youtube.com/watch?v=BHACKCNDMW8',
                'duration_label' => '03:10',
                'thumbnail_path' => 'tours/svaneti-main.jpg',
                'is_active' => true,
                'sort_order' => 3,
            ],
        ];

        $disk = Storage::disk('public');

        foreach ($videos as $videoData) {
            $thumbPath = $videoData['thumbnail_path'];
            unset($videoData['thumbnail_path']);

            $video = Video::query()->create($videoData);

            if ($disk->exists($thumbPath)) {
                $video->addMedia($disk->path($thumbPath))
                    ->preservingOriginal()
                    ->toMediaCollection('thumbnail');
            }
        }
    }
}
