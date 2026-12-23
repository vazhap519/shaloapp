<?php

namespace Tests\Feature;

use App\Services\WebpImageConverter;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageConversionTest extends TestCase
{
    public function test_conversion_is_repeatable_and_retains_the_original(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP is unavailable');
        }
        $disk = Storage::fake('public');
        imagepng(imagecreatetruecolor(32, 24), $disk->path('cover.png'));
        $path = WebpImageConverter::convertPublicPathToWebp('cover.png');
        $disk->assertExists(['cover.png', $path]);
        $this->assertSame('image/webp', getimagesize($disk->path($path))['mime']);
        $this->assertSame($path, WebpImageConverter::convertPublicPathToWebp('cover.png'));
    }
}
