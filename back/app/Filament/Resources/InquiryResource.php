<?php

namespace App\Filament\Resources;

use App\Filament\Resources\InquiryResource\Pages;
use App\Models\Inquiry;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class InquiryResource extends Resource
{
    protected static ?string $model = Inquiry::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-inbox-arrow-down';

    protected static string | UnitEnum | null $navigationGroup = 'Бронирование';

    protected static ?string $navigationLabel = 'Заявки';

    protected static ?string $modelLabel = 'Заявка';

    protected static ?string $pluralModelLabel = 'Заявки';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $count = Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Стоимость и транспорт на момент бронирования')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('vehicle_name')->label('Автомобиль')->disabled()->dehydrated(false),
                        TextInput::make('vehicle_capacity')->label('Количество мест')->disabled()->dehydrated(false),
                        TextInput::make('price_type')->label('Тип тарифа')->disabled()->dehydrated(false),
                        TextInput::make('unit_price')->label('Стоимость за единицу')->disabled()->dehydrated(false),
                        TextInput::make('total_price')->label('Итоговая стоимость')->disabled()->dehydrated(false),
                        TextInput::make('currency')->label('Валюта')->disabled()->dehydrated(false),
                        TextInput::make('day_count')->label('Количество дней')->disabled()->dehydrated(false),
                    ])
                    ->visible(fn (?Inquiry $record): bool => $record !== null && $record->total_price !== null),
                Section::make('Данные заявки')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Имя клиента')
                            ->required()
                            ->maxLength(120),

                        TextInput::make('contact_info')
                            ->label('Контакт (Телефон / WhatsApp / Telegram)')
                            ->required()
                            ->maxLength(180),

                        Select::make('tour_id')
                            ->label('Выбранный тур')
                            ->relationship('tour', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('confirmation_email')
                            ->label('Email для подтверждения заявки')
                            ->disabled()->dehydrated(false)
                            ->visible(fn (?Inquiry $record): bool => filled($record?->confirmation_email)),

                        \Filament\Infolists\Components\TextEntry::make('changes')
                            ->label('История статусов')
                            ->state(fn (?Inquiry $record): array => collect($record?->status_history ?? [])
                                ->map(fn (array $entry): string => $entry['at'].' · '.
                                    (Inquiry::STATUS_LABELS[$entry['from']] ?? '—').' → '.
                                    (Inquiry::STATUS_LABELS[$entry['to']] ?? '—'))->all())
                            ->listWithLineBreaks()
                            ->visible(fn (?Inquiry $record): bool => filled($record?->status_history))
                            ->columnSpanFull(),

                        Select::make('status')
                            ->label('Статус')
                            ->required()
                            ->default(Inquiry::STATUS_NEW)
                            ->options(Inquiry::STATUS_LABELS),

                        Select::make('preferred_channel')
                            ->label('Предпочитаемый способ связи')
                            ->options([
                                'whatsapp' => 'WhatsApp',
                                'telegram' => 'Telegram',
                                'phone' => 'Телефонный звонок',
                            ])
                            ->nullable(),

                        TextInput::make('preferred_date')
                            ->label('Желаемая дата')
                            ->maxLength(64),

                        TextInput::make('guests_count')
                            ->label('Количество участников')
                            ->numeric()
                            ->minValue(1)
                            ->maxValue(8),

                        Select::make('source')
                            ->label('Источник заявки')
                            ->options(Inquiry::SOURCE_LABELS)
                            ->default(Inquiry::SOURCE_WEBSITE)
                            ->disabled()
                            ->dehydrated(false),

                        TextInput::make('telegram_chat_id')
                            ->label('Telegram Chat ID туриста')
                            ->disabled()
                            ->dehydrated(false)
                            ->visible(fn (?Inquiry $record): bool => filled($record?->telegram_chat_id)),

                        Textarea::make('message')
                            ->label('Сообщение / пожелания')
                            ->rows(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('id')
                    ->label('#')
                    ->sortable(),

                TextColumn::make('name')
                    ->label('Имя')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('contact_info')
                    ->label('Контакты')
                    ->searchable()
                    ->copyable(),

                TextColumn::make('tour.title')
                    ->label('Тур')
                    ->placeholder('Общий вопрос')
                    ->limit(35),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Inquiry::STATUS_LABELS[$state] ?? $state)
                    ->color(fn (string $state): string => match ($state) {
                        Inquiry::STATUS_NEW => 'warning',
                        Inquiry::STATUS_IN_PROGRESS => 'info',
                        Inquiry::STATUS_CONFIRMED => 'success',
                        default => 'gray',
                    }),

                TextColumn::make('source')
                    ->label('Источник')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => Inquiry::SOURCE_LABELS[$state ?? Inquiry::SOURCE_WEBSITE] ?? ($state ?? 'Сайт'))
                    ->color(fn (?string $state): string => $state === Inquiry::SOURCE_TELEGRAM ? 'info' : 'gray')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options(Inquiry::STATUS_LABELS),
                SelectFilter::make('source')
                    ->label('Источник')
                    ->options(Inquiry::SOURCE_LABELS),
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
            'index' => Pages\ListInquiries::route('/'),
            'create' => Pages\CreateInquiry::route('/create'),
            'edit' => Pages\EditInquiry::route('/{record}/edit'),
        ];
    }
}
