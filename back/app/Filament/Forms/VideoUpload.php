<?php

namespace App\Filament\Forms;

use Filament\Forms\Components\SpatieMediaLibraryFileUpload;

final class VideoUpload
{
    public static function make(string $label): SpatieMediaLibraryFileUpload
    {
        $limitKiB = intdiv((int) config('media-library.max_file_size'), 1024);
        $limitMiB = $limitKiB / 1024;

        return SpatieMediaLibraryFileUpload::make('video_file')
            ->label("{$label} (MP4 / WebM / MOV, до {$limitMiB} МБ)")
            ->collection('video_file')
            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
            ->maxSize($limitKiB);
    }
}
