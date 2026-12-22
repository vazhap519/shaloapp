<?php

namespace App\Http\Resources\Api\V1;

use App\Services\MediaUrlResolver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostListResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $coverUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'cover_image',
            'webp',
            $this->cover_image
        );

        $thumbUrl = MediaUrlResolver::fromModelSingle(
            $this->resource,
            'cover_image',
            'thumb',
            $this->cover_image
        );

        return [
            'id' => $this->id,
            'title' => $this->title,
            'slug' => $this->slug,
            'category' => $this->category,
            'excerpt' => $this->excerpt,
            'cover_image' => $coverUrl,
            'thumb_image' => $thumbUrl ?? $coverUrl,
            'image_alt' => $this->image_alt ?: $this->title,
            'author_name' => $this->author_name,
            'reading_time_minutes' => (int) ($this->reading_time_minutes ?: 5),
            'published_at' => $this->published_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
