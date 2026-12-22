<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Review */
class ReviewResource extends JsonResource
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
            'author_name' => $this->author_name,
            'author_meta' => $this->author_meta,
            'author_avatar' => MediaUrlResolver::fromModelSingle($this->resource, 'author_avatar', 'webp', $this->author_avatar),
            'rating' => (int) $this->rating,
            'text' => $this->text,
            'is_verified' => (bool) $this->is_verified,
        ];
    }
}
