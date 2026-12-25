<?php

namespace App\Filament\Resources;

use App\Filament\Forms\WebpUpload;
use App\Filament\Resources\VideoResource\Pages;
use App\Models\Video;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use UnitEnum;

class VideoResource extends Resource
{
    protected static ?string $model = Video::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-video-camera';

    protected static string | UnitEnum | null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Видео';

    protected static ?string $modelLabel = 'Видео';

    protected static ?string $pluralModelLabel = 'Видео';

    protected static ?int $navigationSort = 2;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Видео из путешествий')
                    ->description('Включите «Отображать на сайте». Видео появится на главной странице и в меню «Видео». Если выбрать тур, ролик появится и на странице этого тура.')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Заголовок видео')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Select::make('tour_id')
                            ->label('Привязка к туру (необязательно)')
                            ->relationship('tour', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('duration_label')
                            ->label('Длительность (напр. 01:45)')
                            ->maxLength(32)
                            ->placeholder('01:45'),

                        TextInput::make('video_url')
                            ->label('Ссылка на видео (YouTube / Vimeo)')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->helperText('Вставьте ссылку YouTube, Shorts или Vimeo. Для YouTube обложка подставится автоматически. Если загружен файл, он имеет приоритет.')
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('video_file')
                            ->label('Загрузка видеофайла (MP4 / WebM / MOV, до 100 МБ)')
                            ->collection('video_file')
                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                            ->maxSize(102400),

                        WebpUpload::make('thumbnail')
                            ->label('Обложка видео / Постер (авто WebP)')
                            ->collection('thumbnail')
                            ->conversion('webp')
                            ->image()
                            ->imageEditor(),

                        Textarea::make('description')
                            ->label('Краткое описание видео')
                            ->rows(3)
                            ->columnSpanFull(),

                        TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),

                        Toggle::make('is_active')
                            ->label('Отображать на сайте')
                            ->default(true),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('thumbnail')
                    ->label('Обложка (WebP)')
                    ->collection('thumbnail')
                    ->conversion('webp')
                    ->square(),

                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->limit(36),

                TextColumn::make('tour.title')
                    ->label('Тур')
                    ->placeholder('Общее видео')
                    ->limit(24),

                TextColumn::make('duration_label')
                    ->label('Длительность')
                    ->badge()
                    ->color('gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                ToggleColumn::make('is_active')
                    ->label('Активно'),

                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('tour_id')
                    ->label('Тур')
                    ->relationship('tour', 'title'),
                TernaryFilter::make('is_active')
                    ->label('Активно'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListVideos::route('/'),
            'create' => Pages\CreateVideo::route('/create'),
            'edit' => Pages\EditVideo::route('/{record}/edit'),
        ];
    }
}
