<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Spatie\Image\Image;
use Throwable;

final class WebpUpload extends SpatieMediaLibraryFileUpload
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->disk('public');

        // Capture removals before upload, but keep the old photos until storage succeeds.
        $this->saveRelationshipsUsing(static function (self $component): void {
            $keep = array_map('strtolower', array_keys($component->getRawState() ?? []));
            $removed = $component->isDeletable()
                ? $component->getScopedMedia()->reject(fn ($m) => in_array(strtolower($m->uuid), $keep, true))
                : collect();
            $component->saveUploadedFiles();
            foreach ($removed as $previous) {
                $previous->fresh()?->delete();
            }
        });

        $this->saveUploadedFileUsing(static function (self $component, TemporaryUploadedFile $file, Model $record): string {
            $bytes = self::encode($file, $component->getStatePath());
            $media = $record->addMediaFromString($bytes)
                ->usingFileName(Str::uuid().'.webp')
                ->usingName(pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME))
                ->toMediaCollection($component->getCollection(), $component->getDiskName());

            return $media->uuid;
        });
    }

    public static function storePublic(FileUpload $component, TemporaryUploadedFile $file): string
    {
        $path = $component->getDirectory().'/'.Str::uuid().'.webp';
        $bytes = self::encode($file, $component->getStatePath());
        if (! Storage::disk('public')->put($path, $bytes, 'public')) {
            throw ValidationException::withMessages([$component->getStatePath() => 'Не удалось сохранить фото.']);
        }

        return $path;
    }

    public static function encode(TemporaryUploadedFile $file, string $field): string
    {
        try {
            $source = $file->getRealPath();
            $info = getimagesize($source);
            if (! $info || $info[0] * $info[1] > 32000000) {
                throw new \RuntimeException('Invalid image dimensions');
            }
            $bytes = $info['mime'] === 'image/webp'
                ? $file->get()
                : base64_decode(Image::useImageDriver('gd')->loadFile($source)->quality(92)->base64('webp', false), true);
            if (! $bytes || ! imagecreatefromstring($bytes) || getimagesizefromstring($bytes)['mime'] !== 'image/webp') {
                throw new \RuntimeException('WebP decoding failed');
            }

            return $bytes;
        } catch (Throwable $e) {
            report($e);
            throw ValidationException::withMessages([$field => 'Не удалось создать WebP. Выберите другое фото (до 32 Мп).']);
        }
    }
}
