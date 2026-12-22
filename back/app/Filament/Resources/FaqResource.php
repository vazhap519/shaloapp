<?php

namespace App\Filament\Resources;

use App\Filament\Resources\FaqResource\Pages;
use App\Models\Faq;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

class FaqResource extends Resource
{
    protected static ?string $model = Faq::class;

    protected static string | BackedEnum | null $navigationIcon = 'heroicon-o-question-mark-circle';

    protected static string | UnitEnum | null $navigationGroup = 'Контент';

    protected static ?string $navigationLabel = 'Частые вопросы (FAQ)';

    protected static ?string $modelLabel = 'Вопрос (FAQ)';

    protected static ?string $pluralModelLabel = 'Частые вопросы (FAQ)';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Вопрос и ответ')
                    ->columns(2)
                    ->schema([
                        Select::make('page')
                            ->label('Раздел / Страница')
                            ->required()
                            ->default('tours')
                            ->options(Faq::PAGE_OPTIONS),

                        Select::make('tour_id')
                            ->label('Привязка к конкретному туру (необязательно)')
                            ->relationship('tour', 'title')
                            ->searchable()
                            ->preload()
                            ->nullable(),

                        TextInput::make('question')
                            ->label('Вопрос')
                            ->required()
                            ->maxLength(255)
                            ->columnSpanFull(),

                        Textarea::make('answer')
                            ->label('Ответ')
                            ->required()
                            ->rows(4)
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
                TextColumn::make('question')
                    ->label('Вопрос')
                    ->searchable()
                    ->limit(42),

                TextColumn::make('page')
                    ->label('Страница')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => Faq::PAGE_OPTIONS[$state] ?? $state),

                TextColumn::make('tour.title')
                    ->label('Тур')
                    ->placeholder('Для всего раздела')
                    ->limit(24),

                ToggleColumn::make('is_active')
                    ->label('Активен'),

                TextColumn::make('sort_order')
                    ->label('Порядок')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('page')
                    ->label('Страница')
                    ->options(Faq::PAGE_OPTIONS),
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
            'index' => Pages\ListFaqs::route('/'),
            'create' => Pages\CreateFaq::route('/create'),
            'edit' => Pages\EditFaq::route('/{record}/edit'),
        ];
    }
}
