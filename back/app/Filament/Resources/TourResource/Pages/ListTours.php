<?php

namespace App\Filament\Resources\TourResource\Pages;

use App\Filament\Resources\TourResource;
use App\Services\TourCatalog;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Html;
use Illuminate\Support\HtmlString;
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
                ->modalDescription('XML Shalo Tours, JSON, Word (DOCX) или Excel (XLSX). Совпадающие URL пропускаются. Фотографии и видео добавляются отдельно.')
                ->schema([
                    Html::make(new HtmlString(<<<'HTML'
                        <details class="text-sm">
                          <summary style="cursor:pointer">Образец для Word и Excel</summary>
                          <p>Скопируйте таблицу и замените пример. Для каждого тура добавьте строку с уникальным URL.</p>
                          <div style="overflow-x:auto;max-width:100%">
                            <table style="white-space:nowrap;border-spacing:10px;border-collapse:separate">
                              <thead><tr><th>Название</th><th>URL</th><th>Категория</th><th>Длительность</th><th>Цена</th><th>Тип цены</th><th>Краткое описание</th><th>Описание</th></tr></thead>
                              <tbody><tr><td>Прогулка по Телави</td><td>telavi-walk</td><td>Однодневный</td><td>1 день</td><td>350</td><td>За автомобиль</td><td>Старый город и рынок</td><td>Пешая прогулка по Телави с посещением рынка.</td></tr></tbody>
                            </table>
                          </div>
                          <p>Категории — Однодневный, Многодневный, Винный и гастро, Горы и трекинг.</p>
                          <p>Тип цены — За человека, За группу или За автомобиль. По умолчанию цена в лари.</p>
                        </details>
                        HTML)),
                    FileUpload::make('catalog')->label('XML, JSON, DOCX или XLSX')
                        ->required()->storeFiles(false)->maxSize(10240)->live()
                        ->acceptedFileTypes(['application/xml', 'text/xml', 'application/json', 'text/plain', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip'])
                        ->helperText(function ($state): string {
                            $file = $state;
                            if (is_array($file)) {
                                $file = reset($file);
                            }
                            if (! $file instanceof TemporaryUploadedFile) {
                                return 'До 10 МБ. В Word и Excel используйте таблицу. Первая строка — Название | URL | Категория | Длительность | Цена | Тип цены | Краткое описание | Описание. Далее один тур на строку.';
                            }
                            try {
                                $result = TourCatalog::process(TourCatalog::uploaded($file));

                                return 'Будет добавлено — '.count($result['new']).'. Пропуск — '.count($result['skip']).'. '.implode(', ', $result['skip']);
                            } catch (\InvalidArgumentException $e) {
                                return $e->getMessage();
                            }
                        }),
                ])->action(function (array $data, Action $action) {
                    abort_unless(TourResource::canCreate(), 403);
                    try {
                        $result = TourCatalog::process(TourCatalog::uploaded($data['catalog']), true);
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
