<?php

namespace App\Filament\Widgets;

use App\Models\Inquiry;
use App\Models\Post;
use App\Models\Tour;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class GeoToursStatsOverview extends StatsOverviewWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $newInquiries = Inquiry::query()->where('status', Inquiry::STATUS_NEW)->count();
        $monthlyInquiries = Inquiry::query()
            ->where('created_at', '>=', now()->subDays(30))
            ->count();
        $activeTours = Tour::query()->active()->count();
        $publishedPosts = Post::query()->published()->count();

        return [
            Stat::make('Новые заявки', (string) $newInquiries)
                ->description('Ожидают обработки')
                ->descriptionIcon('heroicon-m-inbox-arrow-down')
                ->color($newInquiries > 0 ? 'warning' : 'success'),

            Stat::make('Заявки за 30 дней', (string) $monthlyInquiries)
                ->description('Обращения с сайта')
                ->descriptionIcon('heroicon-m-calendar-days')
                ->color('success'),

            Stat::make('Активные туры', (string) $activeTours)
                ->description('Опубликованы в каталоге')
                ->descriptionIcon('heroicon-m-map')
                ->color('primary'),

            Stat::make('Статьи блога', (string) $publishedPosts)
                ->description('Опубликованные гиды')
                ->descriptionIcon('heroicon-m-document-text')
                ->color('info'),
        ];
    }
}
