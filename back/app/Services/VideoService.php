<?php

namespace App\Services;

use App\Models\Video;
use Illuminate\Database\Eloquent\Collection;

final class VideoService
{
    /**
     * @return Collection<int, Video>
     */
    public function getActiveVideos(?int $tourId = null): Collection
    {
        return Video::query()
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
