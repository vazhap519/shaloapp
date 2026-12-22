<?php

namespace App\Services;

use App\Models\Tour;
use Illuminate\Database\Eloquent\Collection;

final class TourService
{
    /**
     * @return Collection<int, Tour>
     */
    public function getActiveTours(?string $category = null): Collection
    {
        return Tour::query()
            ->with('media')
            ->active()
            ->when(
                filled($category) && $category !== 'all',
                fn ($query) => $query->where('category', $category)
            )
            ->ordered()
            ->get();
    }

    public function findActiveBySlug(string $slug): Tour
    {
        return Tour::query()
            ->with('media')
            ->active()
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
