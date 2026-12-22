<?php

namespace App\Services;

use App\Models\Faq;
use Illuminate\Database\Eloquent\Collection;

final class FaqService
{
    /**
     * @return Collection<int, Faq>
     */
    public function getActiveFaqs(?string $page = null, ?int $tourId = null): Collection
    {
        return Faq::query()
            ->active()
            ->when(
                $tourId !== null,
                fn ($query) => $query->where(function ($q) use ($tourId): void {
                    $q->where('tour_id', $tourId)
                        ->orWhere(fn ($inner) => $inner->whereNull('tour_id')->whereIn('page', ['tours', 'general']));
                }),
                fn ($query) => $query->when(
                    filled($page),
                    fn ($q) => $q->whereNull('tour_id')->whereIn('page', [$page, 'general'])
                )
            )
            ->ordered()
            ->get();
    }
}
