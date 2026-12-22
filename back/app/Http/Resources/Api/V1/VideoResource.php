<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Video */
class VideoResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tour_id' => $this->tour_id,
            'tour_title' => $this->relationLoaded('tour') ? $this->tour?->title : null,
            'tour_slug' => $this->relationLoaded('tour') ? $this->tour?->slug : null,
            'title' => $this->title,
            'description' => $this->description,
            'video_url' => $this->video_url,
            'video_file_url' => MediaUrlResolver::fromModelSingle($this->resource, 'video_file', ''),
            'thumbnail' => MediaUrlResolver::fromModelSingle($this->resource, 'thumbnail', 'webp'),
            'duration_label' => $this->duration_label,
        ];
    }
}
