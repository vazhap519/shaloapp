<?php

namespace App\Services;

use App\Models\Review;
use Illuminate\Database\Eloquent\Collection;

final class ReviewService
{
    /**
     * @return Collection<int, Review>
     */
    public function getActiveReviews(?int $tourId = null): Collection
    {
        return Review::query()
            ->with(['tour:id,title,slug', 'media'])
            ->active()
            ->when(
                $tourId !== null,
                fn ($query) => $query->where(fn ($q) => $q->where('tour_id', $tourId)->orWhereNull('tour_id'))
            )
            ->ordered()
            ->get();
    }
}
