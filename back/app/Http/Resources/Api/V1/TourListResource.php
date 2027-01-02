<?php

namespace App\Http\Resources\Api\V1;

use App\Models\Tour;
use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Tour */
class TourListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $mainImageUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'main_image',
            'webp',
            $this->main_image
        );

        $thumbImageUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'main_image',
            'thumb',
            $this->main_image
        );

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'canonical_url' => $this->canonical_url,
            'robots' => $this->robots ?: 'index, follow',
            'category' => $this->category,
            'region' => $this->region,
            'badge' => $this->badge,
            'secondary_badge' => $this->secondary_badge,
            'route_summary' => $this->route_summary,
            'group_size' => $this->group_size,
            'difficulty_level' => $this->difficulty_level,
            'start_location' => $this->start_location,
            'rating' => $this->resource->publicRating(),
            'reviews_count' => (int) $this->reviews_count,
            'short_description' => $this->short_description,
            'duration_days' => $this->duration_days,
            'price' => (float) $this->price,
            'vehicle_options' => $this->vehicle_options ?? [],
            'vehicle_type' => $this->vehicle_type,
            'day_count' => $this->day_count,
            'daily_price' => $this->daily_price === null ? null : (float) $this->daily_price,
            'price_type' => $this->price_type ?? 'person',
            'currency' => $this->currency ?: '₾',
            'main_image' => $mainImageUrl,
            'thumb_image' => $thumbImageUrl ?? $mainImageUrl,
            'image_alt' => $this->image_alt ?: $this->title,
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
