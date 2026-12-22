<?php

namespace App\Filament\Resources;

use App\Filament\Resources\PostResource\Pages;
use App\Models\Post;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\SpatieMediaLibraryImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class PostResource extends Resource
{
    protected static ?string $model = Post::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-document-text';

    protected static string | UnitEnum | null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Блог и гиды';

    protected static ?string $modelLabel = 'Статья';

    protected static ?string $pluralModelLabel = 'Статьи блога';

    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основная информация')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Заголовок статьи')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, ?Post $record): void {
                                if ($record === null && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            })
                            ->columnSpanFull(),

                        TextInput::make('slug')
                            ->label('URL Slug')
                            ->required()
                            ->unique(ignoreRecord: true)
                            ->maxLength(255),

                        Select::make('category')
                            ->label('Рубрика')
                            ->required()
                            ->default('guides')
                            ->options(Post::CATEGORY_LABELS),

                        TextInput::make('author_name')
                            ->label('Автор (гид / редакция)')
                            ->maxLength(120)
                            ->default('Редакция GeoTours'),

                        TextInput::make('reading_time_minutes')
                            ->label('Время чтения (мин)')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(60)
                            ->default(5),

                        Textarea::make('excerpt')
                            ->label('Краткий анонс')
                            ->required()
                            ->rows(3)
                            ->maxLength(500)
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('cover_image')
                            ->label('Обложка статьи (авто WebP)')
                            ->collection('cover_image')
                            ->conversion('webp')
                            ->image()
                            ->imageEditor()
                            ->columnSpanFull(),

                        TextInput::make('image_alt')
                            ->label('SEO Alt-текст обложки')
                            ->maxLength(255)
                            ->columnSpanFull(),

                        RichEditor::make('content')
                            ->label('Текст статьи')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('SEO и публикация')
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('SEO Meta Title')
                            ->maxLength(160),

                        DateTimePicker::make('published_at')
                            ->label('Дата публикации')
                            ->default(now()),

                        Textarea::make('meta_description')
                            ->label('SEO Meta Description')
                            ->rows(3)
                            ->maxLength(320)
                            ->columnSpanFull(),

                        TagsInput::make('seo_keywords')
                            ->label('SEO ключевые слова')
                            ->columnSpanFull(),

                        Toggle::make('is_published')
                            ->label('Опубликована на сайте')
                            ->default(true),

                        TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('cover_image')
                    ->label('Обложка')
                    ->collection('cover_image')
                    ->conversion('thumb')
                    ->circular(),

                TextColumn::make('title')
                    ->label('Заголовок')
                    ->searchable()
                    ->limit(38),

                TextColumn::make('category')
                    ->label('Рубрика')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Post::CATEGORY_LABELS[$state] ?? $state),

                TextColumn::make('reading_time_minutes')
                    ->label('Чтение')
                    ->suffix(' мин')
                    ->toggleable(isToggledHiddenByDefault: true),

                ToggleColumn::make('is_published')
                    ->label('Опубликована'),

                TextColumn::make('published_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Рубрика')
                    ->options(Post::CATEGORY_LABELS),
                TernaryFilter::make('is_published')
                    ->label('Публикация'),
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
            'index' => Pages\ListPosts::route('/'),
            'create' => Pages\CreatePost::route('/create'),
            'edit' => Pages\EditPost::route('/{record}/edit'),
        ];
    }
}
