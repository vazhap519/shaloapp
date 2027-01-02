<?php

namespace Tests\Feature;

use App\Models\Tour;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TourMediaTest extends TestCase
{
    use RefreshDatabase;

    public function test_media_only_changes_refresh_both_cached_tour_responses(): void
    {
        Storage::fake('public');
        $tour = Tour::create([
            'title' => 'Media QA', 'slug' => 'media-qa', 'duration_days' => '1',
            'short_description' => 'QA', 'full_description' => 'QA', 'price' => 1, 'is_active' => true,
        ]);
        $list = '/api/v1/tours';
        $detail = $list.'/'.$tour->slug;
        $this->getJson($list)->assertOk()->assertJsonPath('data.0.main_image', null);
        $this->getJson($detail)->assertOk()->assertJsonPath('data.main_image', null);

        $photo = $tour->addMedia(UploadedFile::fake()->image('photo.png', 960, 540))->toMediaCollection('main_image', 'public');
        foreach (['webp', 'thumb'] as $conversion) {
            $this->assertSame('image/webp', getimagesize($photo->getPath($conversion))['mime']);
        }
        $this->assertSame(640, getimagesize($photo->getPath('thumb'))[0]);
        $this->getJson($list)->assertJsonPath('data.0.thumb_image', url($photo->getUrl('thumb')));
        $this->getJson($detail)->assertJsonPath('data.main_image', url($photo->getUrl('webp')));

        $photo->delete();
        $this->getJson($list)->assertJsonPath('data.0.thumb_image', null);
        $this->getJson($detail)->assertJsonPath('data.main_image', null);
    }
}
