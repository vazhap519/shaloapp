<?php

namespace App\Filament\Resources;

use App\Filament\Resources\ReviewResource\Pages;
use App\Models\Review;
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

class ReviewResource extends Resource
{
    protected static ?string $model = Review::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-star';

    protected static string | UnitEnum | null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Отзывы';

    protected static ?string $modelLabel = 'Отзыв';

    protected static ?string $pluralModelLabel = 'Отзывы';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Отзыв путешественника')
                    ->columns(2)
                    ->schema([
                        TextInput::make('author_name')
                            ->label('Имя автора')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('author_meta')
                            ->label('Город / дата поездки')
                            ->maxLength(160)
                            ->placeholder('Москва • Май 2025'),

                        Select::make('tour_id')
                            ->label('Тур (необязательно — если пусто, отображается везде)')
                            ->relationship('tour', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        Select::make('rating')
                            ->label('Оценка')
                            ->required()
                            ->default(5)
                            ->options([
                                5 => '5 ★ — Отлично',
                                4 => '4 ★ — Хорошо',
                                3 => '3 ★ — Нормально',
                                2 => '2 ★ — Плохо',
                                1 => '1 ★ — Ужасно',
                            ]),

                        SpatieMediaLibraryFileUpload::make('author_avatar')
                            ->label('Аватар автора (авто WebP)')
                            ->collection('author_avatar')
                            ->conversion('webp')
                            ->image()
                            ->avatar(),

                        TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),

                        Textarea::make('text')
                            ->label('Текст отзыва')
                            ->required()
                            ->rows(4)
                            ->columnSpanFull(),

                        Toggle::make('is_verified')
                            ->label('Проверенный отзыв')
                            ->default(true),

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
                SpatieMediaLibraryImageColumn::make('author_avatar')
                    ->label('Фото (WebP)')
                    ->collection('author_avatar')
                    ->conversion('webp')
                    ->circular(),

                TextColumn::make('author_name')
                    ->label('Автор')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('tour.title')
                    ->label('Тур')
                    ->placeholder('Общий отзыв')
                    ->limit(32),

                TextColumn::make('rating')
                    ->label('Оценка')
                    ->formatStateUsing(fn (int $state): string => $state . ' ★')
                    ->badge()
                    ->color('warning'),

                ToggleColumn::make('is_active')
                    ->label('Активен'),

                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('tour_id')
                    ->label('Тур')
                    ->relationship('tour', 'title'),
                TernaryFilter::make('is_active')
                    ->label('Активен'),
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
            'index' => Pages\ListReviews::route('/'),
            'create' => Pages\CreateReview::route('/create'),
            'edit' => Pages\EditReview::route('/{record}/edit'),
        ];
    }
}
