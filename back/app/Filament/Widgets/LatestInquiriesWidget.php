<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\InquiryResource;
use App\Models\Inquiry;
use Filament\Actions\Action;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class LatestInquiriesWidget extends TableWidget
{
    protected static ?int $sort = 2;

    protected int | string | array $columnSpan = 'full';

    protected static ?string $heading = 'Последние заявки и бронирования';

    public function table(Table $table): Table
    {
        return $table
            ->query(
                Inquiry::query()
                    ->with('tour:id,title')
                    ->latest('created_at')
                    ->limit(5)
            )
            ->paginated(false)
            ->columns([
                TextColumn::make('name')
                    ->label('Клиент'),

                TextColumn::make('contact_info')
                    ->label('Контакт')
                    ->copyable(),

                TextColumn::make('tour.title')
                    ->label('Тур')
                    ->placeholder('Общий вопрос')
                    ->limit(36),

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

                TextColumn::make('created_at')
                    ->label('Дата')
                    ->dateTime('d.m.Y H:i'),
            ])
            ->recordActions([
                Action::make('open')
                    ->label('Открыть')
                    ->icon('heroicon-o-arrow-top-right-on-square')
                    ->url(fn (Inquiry $record): string => InquiryResource::getUrl('edit', ['record' => $record])),
            ]);
    }
}
