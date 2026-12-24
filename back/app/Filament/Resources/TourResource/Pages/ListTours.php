<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Filament\Resources\TourResource;
use App\Services\TourCatalog;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class ListTours extends ListRecords
{
    protected static string $resource = TourResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('importTours')
                ->label('Импорт')->color('gray')->icon('heroicon-o-arrow-up-tray')
                ->visible(fn () => TourResource::canCreate())
                ->modalHeading('Импорт туров')->modalSubmitActionLabel('Добавить черновики')
                ->modalDescription('XML Shalo Tours или JSON из экспорта. Совпадающие URL пропускаются. Фотографии и видео добавляются отдельно.')
                ->schema([
                    FileUpload::make('catalog')->label('Файл XML или JSON')
                        ->required()->storeFiles(false)->maxSize(10240)->live()
                        ->acceptedFileTypes(['application/xml', 'text/xml', 'application/json', 'text/plain'])
                        ->helperText(function ($state): string {
                            $file = $state;
                            if (is_array($file)) {
                                $file = reset($file);
                            }
                            if (! $file instanceof TemporaryUploadedFile) {
                                return 'До 10 МБ';
                            }
                            try {
                                $result = TourCatalog::process(TourCatalog::parse($file->get()));

                                return 'Будет добавлено — '.count($result['new']).'. Пропуск — '.count($result['skip']).'. '.implode(', ', $result['skip']);
                            } catch (\InvalidArgumentException $e) {
                                return $e->getMessage();
                            }
                        }),
                ])->action(function (array $data, Action $action) {
                    abort_unless(TourResource::canCreate(), 403);
                    try {
                        $result = TourCatalog::process(TourCatalog::parse($data['catalog']->get()), true);
                    } catch (\InvalidArgumentException $e) {
                        Notification::make()->danger()->title('Импорт отменён')->body($e->getMessage())->send();
                        $action->halt();
                    }
                    Notification::make()->success()
                        ->title('Добавлено — '.count($result['new']).'. Пропущено — '.count($result['skip']))->send();
                    $this->resetTable();
                }),
            Action::make('exportTours')
                ->label('Экспорт JSON')->color('gray')->icon('heroicon-o-arrow-down-tray')
                ->tooltip('Все туры без медиафайлов')
                ->action(fn () => response()->streamDownload(
                    static function () {
                        echo TourCatalog::export();
                    },
                    'shalotours-'.now()->format('Y-m-d').'.json',
                    ['Content-Type' => 'application/json']
                )),
            CreateAction::make()->label('Добавить тур'),
        ];
    }
}
