<?php

namespace App\Filament\Resources;

use App\Filament\Forms\WebpUpload;
use App\Filament\Resources\SettingResource\Pages;
use App\Models\Setting;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class SettingResource extends Resource
{
    protected static ?string $model = Setting::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-cog-6-tooth';

    protected static string | UnitEnum | null $navigationGroup = 'Настройки';

    protected static ?string $navigationLabel = 'Настройки сайта';

    protected static ?string $modelLabel = 'Настройки сайта';

    protected static ?string $pluralModelLabel = 'Настройки сайта';

    protected static ?int $navigationSort = 10;

    public static function canCreate(): bool
    {
        return Setting::query()->count() === 0;
    }

    public static function canDelete($record): bool
    {
        return false;
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Tabs::make('Настройки')
                    ->columnSpanFull()
                    ->tabs([
                        Tab::make('Главная')
                            ->icon('heroicon-o-home')
                            ->columns(2)
                            ->schema([
                                TextInput::make('site_name')
                                    ->label('Название бренда')
                                    ->required(),
                                TextInput::make('site_tagline')
                                    ->label('Подзаголовок бренда')
                                    ->required(),
                                WebpUpload::make('site_logo')
                                    ->label('Логотип сайта (авто WebP)')
                                    ->collection('site_logo')
                                    ->conversion('webp')
                                    ->image(),
                                WebpUpload::make('favicon')
                                    ->label('Favicon')
                                    ->collection('favicon')
                                    ->image()
                                    ->acceptedFileTypes(['image/png', 'image/webp'])
                                    ->maxSize(1024)
                                    ->rules(['dimensions:ratio=1/1,min_width=32,max_width=1024'])
                                    ->validationMessages([
                                        'dimensions' => 'Выберите квадратный PNG или WebP от 32 до 1024 пикселей.',
                                    ])
                                    ->helperText('Иконка сайта. Квадратный PNG или WebP до 1 МБ, рекомендуем 512 × 512. Удалите, чтобы вернуть стандартную иконку.'),
                                Textarea::make('footer_description')
                                    ->label('Описание бренда в подвале (Footer)')
                                    ->rows(3),
                                TextInput::make('hero_badge')
                                    ->label('Бейдж над заголовком Hero')
                                    ->columnSpanFull(),
                                TextInput::make('hero_title')
                                    ->label('Заголовок Hero-секции')
                                    ->required()
                                    ->columnSpanFull(),
                                Textarea::make('hero_subtitle')
                                    ->label('Подзаголовок Hero-секции')
                                    ->rows(3)
                                    ->required()
                                    ->columnSpanFull(),
                                WebpUpload::make('hero_image')
                                    ->label('Фоновое фото Hero (авто WebP)')
                                    ->collection('hero_image')
                                    ->conversion('webp')
                                    ->image()
                                    ->maxSize(10240)
                                    ->validationMessages([
                                        'max' => 'Файл слишком большой. Выберите фото до 10 МБ.',
                                        'uploaded' => 'Загрузка не удалась. Выберите фото до 10 МБ и повторите попытку.',
                                        'image' => 'Выберите изображение в формате JPEG, PNG или WebP.',
                                    ])
                                    ->helperText('До 10 МБ. Изображение будет преобразовано в WebP.')
                                    ->columnSpanFull(),
                                TagsInput::make('hero_trust_badges')
                                    ->label('Плашки доверия под поиском в Hero')
                                    ->placeholder('Добавить плашку и нажать Enter')
                                    ->columnSpanFull(),
                            ]),

                        Tab::make('Лид-блок')
                            ->icon('heroicon-o-sparkles')
                            ->schema([
                                Repeater::make('home_advantages')
                                    ->label('Блок «Почему путешественники выбирают нас» (Главная)')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('title')->label('Заголовок')->required(),
                                        TextInput::make('badge')->label('Нижний бейдж')->required(),
                                        Textarea::make('description')->label('Описание')->rows(2)->required()->columnSpanFull(),
                                    ])
                                    ->collapsible(),
                                TextInput::make('lead_magnet_badge')
                                    ->label('Лид-блок: верхний бейдж'),
                                TextInput::make('lead_magnet_title')
                                    ->label('Лид-блок: заголовок'),
                                Textarea::make('lead_magnet_subtitle')
                                    ->label('Лид-блок: описание')
                                    ->rows(3),
                                TagsInput::make('lead_magnet_bullets')
                                    ->label('Лид-блок: пункты преимуществ')
                                    ->placeholder('Добавить пункт'),
                            ]),

                        Tab::make('О нас')
                            ->icon('heroicon-o-information-circle')
                            ->schema([
                                TextInput::make('about_badge')
                                    ->label('Бейдж в шапке «О нас»'),
                                TextInput::make('about_title')
                                    ->label('Заголовок «О нас»')
                                    ->required(),
                                Textarea::make('about_subtitle')
                                    ->label('Вводный абзац')
                                    ->rows(3),
                                RichEditor::make('about_story')
                                    ->label('История компании'),
                                Textarea::make('about_quote')
                                    ->label('Цитата основателей')
                                    ->rows(2),
                                TextInput::make('about_quote_author')
                                    ->label('Автор цитаты'),
                                WebpUpload::make('about_images')
                                    ->label('Фотографии для галереи «О нас» (авто WebP)')
                                    ->helperText('На странице появятся все фотографии. Первая станет обложкой галереи.')
                                    ->collection('about_images')
                                    ->conversion('webp')
                                    ->image()
                                    ->multiple()
                                    ->reorderable(),
                                Repeater::make('about_stats')
                                    ->label('Ключевые показатели (статистика)')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('label')->label('Заголовок метрики')->required(),
                                        TextInput::make('value')->label('Значение (напр. 7+ лет)')->required(),
                                        TextInput::make('icon')->label('Иконка')->default('explore'),
                                        Textarea::make('description')->label('Краткое описание')->rows(2)->columnSpanFull(),
                                    ])
                                    ->collapsible(),
                                Repeater::make('about_values')
                                    ->label('Наши принципы / ценности')
                                    ->schema([
                                        TextInput::make('title')->label('Заголовок')->required(),
                                        Textarea::make('description')->label('Описание')->rows(2)->required(),
                                    ])
                                    ->collapsible(),
                                Repeater::make('team_members')
                                    ->label('Команда и гиды (фото автоматически конвертируются в WebP)')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('name')->label('Имя и фамилия')->required(),
                                        TextInput::make('role')->label('Роль / специализация')->required(),
                                        TextInput::make('experience_badge')->label('Бейдж опыта (напр. Опыт 9 лет)'),
                                        TextInput::make('languages')->label('Языки'),
                                        Textarea::make('bio')->label('Описание')->rows(2)->columnSpanFull(),
                                        TextInput::make('quote')->label('Цитата гида')->columnSpanFull(),
                                        FileUpload::make('photo')
                                            ->label('Фото гида (авто WebP при сохранении)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('settings/team')
                                            ->saveUploadedFileUsing(WebpUpload::storePublic(...))
                                            ->columnSpanFull(),
                                    ])
                                    ->collapsible(),
                                Repeater::make('about_process_steps')
                                    ->label('Этапы организации поездки')
                                    ->columns(2)
                                    ->schema([
                                        TextInput::make('step_number')->label('Номер (напр. 01)')->required(),
                                        TextInput::make('title')->label('Заголовок этапа')->required(),
                                        Textarea::make('description')->label('Описание')->rows(2)->required()->columnSpanFull(),
                                    ])
                                    ->collapsible(),
                                TextInput::make('about_cta_badge')->label('CTA баннер: бейдж'),
                                TextInput::make('about_cta_title')->label('CTA баннер: заголовок'),
                                Textarea::make('about_cta_subtitle')->label('CTA баннер: описание')->rows(2),
                            ]),

                        Tab::make('Контакты')
                            ->icon('heroicon-o-phone')
                            ->columns(2)
                            ->schema([
                                TextInput::make('phone')
                                    ->label('Телефон')
                                    ->required(),
                                TextInput::make('working_hours')
                                    ->label('Режим работы'),
                                TextInput::make('email')
                                    ->label('Основной Email')
                                    ->email()
                                    ->required(),
                                TextInput::make('booking_email')
                                    ->label('Email для бронирований')
                                    ->email(),
                                TextInput::make('address')
                                    ->label('Локация / формат работы')
                                    ->required()
                                    ->columnSpanFull(),
                                Textarea::make('address_landmark')
                                    ->label('Дополнительная информация')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Textarea::make('legal_info')
                                    ->label('Юридическая информация / реквизиты')
                                    ->rows(2)
                                    ->columnSpanFull(),
                                Repeater::make('contacts_gallery')
                                    ->label('Фото-лента на странице «Контакты» (авто WebP)')
                                    ->columnSpanFull()
                                    ->schema([
                                        TextInput::make('caption')->label('Подпись на фото'),
                                        FileUpload::make('image')
                                            ->label('Фотография (авто WebP при сохранении)')
                                            ->image()
                                            ->disk('public')
                                            ->directory('settings/contacts')
                                            ->saveUploadedFileUsing(WebpUpload::storePublic(...))
                                            ->helperText('Фото необязательно. Без него карточка не показывается на сайте.'),
                                    ])
                                    ->collapsible(),
                            ]),

                        Tab::make('Мессенджеры')
                            ->icon('heroicon-o-chat-bubble-left-right')
                            ->columns(2)
                            ->schema([
                                TextInput::make('whatsapp_number')
                                    ->label('Номер WhatsApp (только цифры, напр. 995555123456)')
                                    ->required(),
                                TextInput::make('whatsapp_url')
                                    ->label('Ссылка WhatsApp')
                                    ->url()
                                    ->required()
                                    ->placeholder('https://wa.me/995555123456'),
                                TextInput::make('telegram_username')
                                    ->label('Имя пользователя Telegram (без @)')
                                    ->placeholder('username'),
                                TextInput::make('telegram_url')
                                    ->label('Ссылка Telegram')
                                    ->url()
                                    ->placeholder('https://t.me/username'),
                            ]),

                        Tab::make('SEO')
                            ->icon('heroicon-o-globe-alt')
                            ->schema([
                                TextInput::make('default_meta_title')
                                    ->label('Default Meta Title')
                                    ->maxLength(160),
                                Textarea::make('default_meta_description')
                                    ->label('Default Meta Description')
                                    ->rows(3)
                                    ->maxLength(320),
                            ]),

                        Tab::make('Аналитика')
                            ->icon('heroicon-o-chart-bar-square')
                            ->columns(2)
                            ->schema([
                                TextInput::make('ga_measurement_id')
                                    ->label('Google Analytics 4 ID')
                                    ->placeholder('G-XXXXXXXXXX')
                                    ->maxLength(64),
                                TextInput::make('yandex_metrika_id')
                                    ->label('Яндекс.Метрика ID')
                                    ->placeholder('12345678')
                                    ->maxLength(64),
                                TextInput::make('google_site_verification')
                                    ->label('Google Search Console Verification')
                                    ->maxLength(255),
                                TextInput::make('yandex_verification')
                                    ->label('Яндекс.Вебмастер Verification')
                                    ->maxLength(255),
                                TextInput::make('telegram_bot_token')
                                    ->visible(fn (): bool => (bool) config('services.telegram.enabled'))
                                    ->label('Telegram Bot Token для уведомлений')
                                    ->password()
                                    ->revealable()
                                    ->maxLength(255),
                                TextInput::make('telegram_chat_id')
                                    ->visible(fn (): bool => (bool) config('services.telegram.enabled'))
                                    ->label('Telegram Chat ID для заявок')
                                    ->placeholder('-1001234567890')
                                    ->maxLength(100),
                                TextInput::make('telegram_webhook_secret')
                                    ->visible(fn (): bool => (bool) config('services.telegram.enabled'))
                                    ->label('Секрет Telegram Webhook (опционально)')
                                    ->password()
                                    ->revealable()
                                    ->maxLength(255)
                                    ->helperText('Используется для проверки заголовка X-Telegram-Bot-Api-Secret-Token на /api/v1/telegram/webhook')
                                    ->columnSpanFull(),
                            ]),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('site_name')->label('Сайт'),
                TextColumn::make('phone')->label('Телефон'),
                TextColumn::make('email')->label('Email'),
                TextColumn::make('whatsapp_number')->label('WhatsApp'),
                TextColumn::make('telegram_username')->label('Telegram'),
                TextColumn::make('updated_at')->label('Обновлено')->dateTime('d.m.Y H:i'),
            ])
            ->recordActions([
                EditAction::make()->label('Редактировать'),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => Pages\ListSettings::route('/'),
            'edit' => Pages\EditSetting::route('/{record}/edit'),
        ];
    }
}
