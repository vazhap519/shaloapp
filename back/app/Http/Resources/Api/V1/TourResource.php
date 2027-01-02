<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Tour */
class TourResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $itinerary = collect($this->itinerary ?? [])
            ->filter(fn ($item) => is_array($item))
            ->values()
            ->map(fn (array $item, int $index): array => [
                'day_number' => (string) ($item['day_number'] ?? ('День ' . ($index + 1))),
                'title' => (string) ($item['title'] ?? ''),
                'description' => (string) ($item['description'] ?? ''),
            ])
            ->all();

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

        $galleryUrls = MediaUrlResolver::fromModelMany(
            $this->resource,
            'gallery',
            'webp',
            $this->gallery
        );

        $routeMapImageUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'route_map_image',
            'webp'
        );

        $guidePhotoUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'guide_photo',
            'webp'
        );

        $videoFileUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'video_file',
            ''
        );

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'region' => $this->region,
            'badge' => $this->badge,
            'secondary_badge' => $this->secondary_badge,
            'route_summary' => $this->route_summary,
            'route_distance' => $this->route_distance,
            'route_elevation' => $this->route_elevation,
            'transport_type' => $this->transport_type,
            'available_dates' => $this->available_dates ?: [],
            'map_embed_url' => $this->map_embed_url,
            'route_map_image' => $routeMapImageUrl,
            'group_size' => $this->group_size,
            'difficulty_level' => $this->difficulty_level,
            'start_location' => $this->start_location,
            'guide' => [
                'name' => $this->guide_name,
                'role' => $this->guide_role,
                'photo' => $guidePhotoUrl,
            ],
            'rating' => $this->resource->publicRating(),
            'reviews_count' => (int) $this->reviews_count,
            'short_description' => $this->short_description,
            'highlights' => array_values(array_filter($this->highlights ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
            'full_description' => $this->full_description,
            'duration_days' => $this->duration_days,
            'price' => (float) $this->price,
            'vehicle_options' => $this->vehicle_options ?? [],
            'vehicle_type' => $this->vehicle_type,
            'day_count' => $this->day_count,
            'daily_price' => $this->daily_price === null ? null : (float) $this->daily_price,
            'price_type' => $this->price_type ?? 'person',
            'currency' => $this->currency ?: '₾',
            'price_secondary' => $this->price_secondary,
            'main_image' => $mainImageUrl,
            'thumb_image' => $thumbImageUrl ?? $mainImageUrl,
            'image_alt' => $this->image_alt ?: $this->title,
            'video_url' => $this->video_url,
            'video_file_url' => $videoFileUrl,
            'gallery' => $galleryUrls,
            'itinerary' => $itinerary,
            'included' => array_values(array_filter($this->included ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
            'excluded' => array_values(array_filter($this->excluded ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
            'meta_title' => $this->meta_title ?: $this->title,
            'meta_description' => $this->meta_description ?: $this->short_description,
            'seo_keywords' => array_values(array_filter($this->seo_keywords ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
            'og_title' => $this->og_title ?: ($this->meta_title ?: $this->title),
            'og_description' => $this->og_description ?: ($this->meta_description ?: $this->short_description),
            'canonical_url' => $this->canonical_url,
            'robots' => $this->robots ?: 'index, follow',
            'is_active' => (bool) $this->is_active,
            'sort_order' => (int) $this->sort_order,
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
