<?php

namespace Tests\Feature;

use App\Filament\Forms\WebpUpload;
use App\Services\WebpImageConverter;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageConversionTest extends TestCase
{
    public function test_admin_upload_is_a_decodable_webp_before_the_source_is_removed(): void
    {
        $disk = Storage::fake('local');
        $disk->makeDirectory('livewire-tmp');
        foreach (['imagepng', 'imagejpeg', 'imagewebp'] as $write) {
            $write(imagecreatetruecolor(32, 24), $disk->path('livewire-tmp/photo.bin'));
            $file = new TemporaryUploadedFile('photo.bin', 'local');
            $bytes = WebpUpload::encode($file, 'photo');
            $this->assertSame('image/webp', getimagesizefromstring($bytes)['mime']);
            $this->assertSame(32, imagesx(imagecreatefromstring($bytes)));
            $disk->assertExists('livewire-tmp/photo.bin');
        }
    }

    public function test_invalid_upload_does_not_remove_the_source(): void
    {
        $disk = Storage::fake('local');
        $disk->put('livewire-tmp/bad.bin', 'not an image');
        try {
            WebpUpload::encode(new TemporaryUploadedFile('bad.bin', 'local'), 'photo');
            $this->fail('Invalid image accepted');
        } catch (ValidationException) {
            $disk->assertExists('livewire-tmp/bad.bin');
        }
    }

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
