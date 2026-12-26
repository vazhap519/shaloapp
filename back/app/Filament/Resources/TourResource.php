<?php

namespace App\Filament\Resources;

use App\Filament\Forms\WebpUpload;
use App\Filament\Resources\TourResource\Pages;
use App\Models\Tour;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\SpatieMediaLibraryFileUpload;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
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

class TourResource extends Resource
{
    protected static ?string $model = Tour::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-map';

    protected static string | UnitEnum | null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Туры';

    protected static ?string $modelLabel = 'Тур';

    protected static ?string $pluralModelLabel = 'Туры';

    protected static ?int $navigationSort = 1;

    private static function updateTotal(Get $get, Set $set): void
    {
        $options = $get('vehicle_options') ?? [];
        if ($options) {
            $set('price_type', 'vehicle');
            $rates = array_filter(array_column($options, 'rate'), 'is_numeric');
            $set('daily_price', $rates ? min($rates) : null);
            $set('day_count', $get('day_count') ?: 1);
        }
        if (blank($get('daily_price'))) {
            $set('day_count', null);

            return;
        }
        $days = (int) ($get('day_count') ?? 1);
        $set('day_count', $days);
        $set('duration_days', Tour::durationLabel($days));
        $set('price', round((float) $get('daily_price') * $days, 2));
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Основная информация')
                    ->columns(2)
                    ->schema([
                        TextInput::make('title')
                            ->label('Название тура (H1)')
                            ->required()
                            ->maxLength(255)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set, ?Tour $record): void {
                                if ($record === null && filled($state)) {
                                    $set('slug', Str::slug($state));
                                }
                            }),

                        TextInput::make('slug')
                            ->label('URL (Slug)')
                            ->required()
                            ->maxLength(255)
                            ->unique(ignoreRecord: true)
                            ->helperText('Человекопонятный URL для SEO. Генерируется автоматически.'),

                        Select::make('category')
                            ->label('Категория')
                            ->required()
                            ->default('mountain')
                            ->options([
                                'oneday' => 'Однодневный',
                                'multiday' => 'Многодневный',
                                'wine' => 'Винный и гастро',
                                'mountain' => 'Горы и трекинг',
                            ]),

                        TextInput::make('region')
                            ->label('Регион Грузии')
                            ->maxLength(120)
                            ->placeholder('Мцхета-Мтианети (Казбеги), Кахетия, Сванетия'),

                        TextInput::make('badge')
                            ->label('Основной бейдж (на карточке)')
                            ->maxLength(80)
                            ->placeholder('Хит продаж, Винный тур, Мини-группа'),

                        TextInput::make('secondary_badge')
                            ->label('Дополнительный бейдж (вторая метка)')
                            ->maxLength(80)
                            ->placeholder('Каждый день, Все включено, Отели 4★'),

                        Repeater::make('vehicle_options')
                            ->label('Автомобили на выбор')
                            ->helperText('Для выбора на сайте добавьте варианты и укажите количество дней. В каталоге появится минимальная стоимость. Без вариантов действует обычная цена тура.')
                            ->columnSpanFull()->columns(2)->defaultItems(0)->maxItems(20)
                            ->addActionLabel('Добавить автомобиль')
                            ->schema([
                                TextInput::make('name')->label('Тип или модель')
                                    ->datalist(Tour::VEHICLES)->required()->distinct()->maxLength(60)
                                    ->columnSpanFull(),
                                TextInput::make('capacity')->label('Мест для гостей')
                                    ->required()->integer()->minValue(1)->maxValue(50),
                                TextInput::make('rate')->label('Цена за сутки')
                                    ->required()->numeric()->minValue(0.01)->maxValue(273972.60)
                                    ->rules(['decimal:0,2'])->live(onBlur: true),
                            ])
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::updateTotal(...)),

                        Select::make('vehicle_type')
                            ->hidden(fn (Get $get): bool => filled($get('vehicle_options')))
                            ->label('Тип автомобиля')
                            ->options(array_combine(Tour::VEHICLES, Tour::VEHICLES))
                            ->placeholder('Не указан')
                            ->in(Tour::VEHICLES),

                        TextInput::make('daily_price')
                            ->hidden(fn (Get $get): bool => filled($get('vehicle_options')))
                            ->label('Цена за 1 день')
                            ->helperText('Для фиксированной цены за весь тур оставьте поле пустым.')
                            ->numeric()->minValue(0)->maxValue(99999999.99)
                            ->rules(['decimal:0,2'])
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::updateTotal(...)),

                        TextInput::make('day_count')
                            ->label('Количество дней')
                            ->visible(fn (Get $get): bool => filled($get('vehicle_options')) || filled($get('daily_price')))
                            ->integer()->required()->minValue(1)->maxValue(365)
                            ->live(onBlur: true)
                            ->afterStateUpdated(self::updateTotal(...)),

                        TextInput::make('duration_days')
                            ->readOnly(fn (Get $get): bool => filled($get('daily_price')))
                            ->label('Длительность')
                            ->required()
                            ->maxLength(120)
                            ->placeholder('5 дней / 4 ночи'),

                        TextInput::make('group_size')
                            ->label('Размер группы')
                            ->maxLength(120)
                            ->placeholder('Мини-группа до 8 чел.'),

                        TextInput::make('difficulty_level')
                            ->label('Уровень сложности')
                            ->maxLength(120)
                            ->placeholder('Легкий (подходит для семей и детей)'),

                        Select::make('price_type')
                            ->hidden(fn (Get $get): bool => filled($get('vehicle_options')))
                            ->label('Тип цены')
                            ->options(Tour::PRICE_TYPES)
                            ->default('person')
                            ->required()
                            ->in(array_keys(Tour::PRICE_TYPES))
                            ->helperText('За группу или автомобиль сумма не умножается на число гостей.'),

                        TextInput::make('price')
                            ->label(fn (Get $get): string => filled($get('vehicle_options')) ? 'За весь тур, от' : 'Стоимость за весь тур')
                            ->readOnly(fn (Get $get): bool => filled($get('daily_price')))
                            ->maxValue(99999999.99)
                            ->numeric()
                            ->required()
                            ->minValue(0),

                        TextInput::make('currency')
                            ->label('Валюта')
                            ->default('₾')
                            ->placeholder('₾')
                            ->required()
                            ->maxLength(10),

                        TextInput::make('route_summary')
                            ->label('Маршрут (ключевые локации через •)')
                            ->columnSpanFull()
                            ->placeholder('Тбилиси • Жинвали • Ананури • Гудаури • Гергети'),

                        TextInput::make('start_location')
                            ->label('Место старта')
                            ->placeholder('Центр Тбилиси / Отель'),

                        TextInput::make('rating')
                            ->label('Рейтинг (AggregateRating SEO)')
                            ->numeric()
                            ->default(4.95)
                            ->step(0.01)
                            ->minValue(1)
                            ->maxValue(5),

                        TextInput::make('reviews_count')
                            ->label('Количество отзывов')
                            ->numeric()
                            ->default(0)
                            ->minValue(0),

                        TextInput::make('sort_order')
                            ->label('Порядок сортировки')
                            ->numeric()
                            ->default(0),

                        Repeater::make('available_dates')
                            ->simple(\Filament\Forms\Components\DatePicker::make('date')->required())
                            ->label('Доступные даты поездки')
                            ->helperText('Если список пуст, дату можно согласовать с гидом.')
                            ->addActionLabel('Добавить дату')
                            ->defaultItems(0)
                            ->columnSpanFull(),

                        Toggle::make('is_active')
                            ->label('Активен (отображать на сайте)')
                            ->default(true)
                            ->columnSpanFull(),
                    ]),

                Section::make('Описание и главные впечатления (SEO-контент)')
                    ->schema([
                        Textarea::make('short_description')
                            ->label('Краткое описание (для карточек и сниппетов)')
                            ->required()
                            ->rows(3),

                        TagsInput::make('highlights')
                            ->label('Главные впечатления / преимущества маршрута (список)')
                            ->placeholder('Добавить пункт и нажать Enter'),

                        RichEditor::make('full_description')
                            ->label('Полное SEO-описание тура (поддерживает заголовки H2/H3, списки и абзацы)')
                            ->required()
                            ->columnSpanFull(),
                    ]),

                Section::make('Медиа и фотогалерея (автоконвертация в WebP)')
                    ->description('Все загруженные изображения автоматически конвертируются в облегченный формат .webp через Spatie Media Library.')
                    ->columns(2)
                    ->schema([
                        WebpUpload::make('main_image')
                            ->label('Главное фото (авто WebP)')
                            ->collection('main_image')
                            ->conversion('webp')
                            ->image()
                            ->imageEditor(),

                        WebpUpload::make('gallery')
                            ->label('Фотогалерея (авто WebP)')
                            ->collection('gallery')
                            ->conversion('webp')
                            ->multiple()
                            ->reorderable()
                            ->image(),

                        TextInput::make('image_alt')
                            ->label('SEO Alt-текст главного фото')
                            ->maxLength(220)
                            ->placeholder('Троицкая церковь Гергети на фоне горы Казбек — тур по Грузии')
                            ->columnSpanFull(),

                        WebpUpload::make('route_map_image')
                            ->label('Карта маршрута')
                            ->collection('route_map_image')
                            ->image(),

                        TextInput::make('map_embed_url')
                            ->label('Google Maps — маршрут или интерактивная карта')
                            ->helperText('Обычная ссылка открывает маршрут в Google Maps. Для интерактивной карты вставьте URL из атрибута src кода iframe (https://www.google.com/maps/embed?...).')
                            ->placeholder('https://www.google.com/maps/embed?...')
                            ->url()->maxLength(2048),

                        TextInput::make('video_url')
                            ->label('Видео о туре (ссылка YouTube / Vimeo)')
                            ->url()
                            ->maxLength(255)
                            ->placeholder('https://www.youtube.com/watch?v=...')
                            ->columnSpanFull(),

                        SpatieMediaLibraryFileUpload::make('video_file')
                            ->label('Или загрузить видеофайл (MP4 / WebM / MOV, до 100 МБ)')
                            ->collection('video_file')
                            ->acceptedFileTypes(['video/mp4', 'video/webm', 'video/quicktime'])
                            ->maxSize(102400)
                            ->columnSpanFull(),
                    ]),

                Section::make('Ведущий гид и детали маршрута')
                    ->columns(2)
                    ->collapsed()
                    ->schema([
                        TextInput::make('route_distance')
                            ->label('Дистанция маршрута (напр. 174 км)')
                            ->maxLength(80),

                        TextInput::make('route_elevation')
                            ->label('Высотный профиль (напр. От 450 м до 2395 м)')
                            ->maxLength(140),

                        TextInput::make('transport_type')
                            ->label('Тип транспорта (напр. Асфальт + 4х4)')
                            ->maxLength(80),

                        TextInput::make('guide_name')
                            ->label('Имя ведущего гида')
                            ->maxLength(120)
                            ->placeholder('Георгий Бакрадзе'),

                        TextInput::make('guide_role')
                            ->label('Роль и опыт гида')
                            ->maxLength(160)
                            ->placeholder('Ведущий гид по Кавказу, опыт 9 лет')
                            ->columnSpanFull(),

                        WebpUpload::make('guide_photo')
                            ->label('Фото гида (авто WebP)')
                            ->collection('guide_photo')
                            ->conversion('webp')
                            ->image()
                            ->avatar(),
                    ]),

                Section::make('Программа по дням')
                    ->schema([
                        Repeater::make('itinerary')
                            ->label('Расписание маршрута (попадает в JSON-LD TouristTrip)')
                            ->schema([
                                TextInput::make('day_number')
                                    ->label('День / Время')
                                    ->required()
                                    ->placeholder('День 1 или 08:30'),
                                TextInput::make('title')
                                    ->label('Заголовок этапа')
                                    ->required(),
                                Textarea::make('description')
                                    ->label('Подробное описание')
                                    ->rows(3)
                                    ->required()
                                    ->columnSpanFull(),
                            ])
                            ->columns(2)
                            ->collapsible()
                            ->itemLabel(fn (array $state): ?string => trim(($state['day_number'] ?? '') . ' — ' . ($state['title'] ?? '')) ?: null),
                    ]),

                Section::make('Условия тура (Включено / Не включено)')
                    ->columns(2)
                    ->schema([
                        TagsInput::make('included')
                            ->label('Что входит в стоимость')
                            ->placeholder('Добавить пункт и нажать Enter'),

                        TagsInput::make('excluded')
                            ->label('Что не входит в стоимость')
                            ->placeholder('Добавить пункт и нажать Enter'),
                    ]),

                Section::make('Продвинутые SEO-настройки (Google / Яндекс / OpenGraph)')
                    ->columns(2)
                    ->schema([
                        TextInput::make('meta_title')
                            ->label('Meta Title (рекомендуется 50–65 символов)')
                            ->maxLength(160)
                            ->columnSpanFull(),

                        Textarea::make('meta_description')
                            ->label('Meta Description (рекомендуется 140–160 символов)')
                            ->rows(3)
                            ->maxLength(320)
                            ->columnSpanFull(),

                        TagsInput::make('seo_keywords')
                            ->label('Ключевые слова (SEO Keywords / поисковые запросы)')
                            ->placeholder('Например: тур в казбеги из тбилиси')
                            ->columnSpanFull(),

                        TextInput::make('og_title')
                            ->label('OpenGraph Title (для Telegram / WhatsApp / соцсетей)')
                            ->maxLength(160),

                        Select::make('robots')
                            ->label('Индексация (Robots)')
                            ->default('index, follow')
                            ->options([
                                'index, follow' => 'index, follow (Индексировать)',
                                'noindex, follow' => 'noindex, follow (Не индексировать)',
                                'noindex, nofollow' => 'noindex, nofollow (Закрыть полностью)',
                            ]),

                        Textarea::make('og_description')
                            ->label('OpenGraph Description (превью при отправке ссылки)')
                            ->rows(2)
                            ->maxLength(300)
                            ->columnSpanFull(),

                        TextInput::make('canonical_url')
                            ->label('Canonical URL (оставьте пустым для автоматического)')
                            ->url()
                            ->maxLength(255)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                SpatieMediaLibraryImageColumn::make('main_image')
                    ->label('Фото (WebP)')
                    ->collection('main_image')
                    ->conversion('thumb')
                    ->square(),

                TextColumn::make('title')
                    ->label('Название')
                    ->searchable()
                    ->sortable()
                    ->limit(42),

                TextColumn::make('region')
                    ->label('Регион')
                    ->toggleable(),

                TextColumn::make('duration_days')
                    ->label('Длительность')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('price')
                    ->label('Цена')
                    ->formatStateUsing(fn (Tour $record): string => ($record->currency ?: '₾') . number_format((float) $record->price, 2, ',', ' ').' '.$record->priceUnit())
                    ->sortable(),

                ToggleColumn::make('is_active')
                    ->label('Активен'),

                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category')
                    ->label('Категория')
                    ->options([
                        'oneday' => 'Однодневный',
                        'multiday' => 'Многодневный',
                        'wine' => 'Винный и гастро',
                        'mountain' => 'Горы и трекинг',
                    ]),
                TernaryFilter::make('is_active')
                    ->label('Статус публикации'),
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
            'index' => Pages\ListTours::route('/'),
            'create' => Pages\CreateTour::route('/create'),
            'edit' => Pages\EditTour::route('/{record}/edit'),
        ];
    }
}
