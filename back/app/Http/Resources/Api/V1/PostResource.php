<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Post */
class PostResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $base = (new PostListResource($this->resource))->resolve($request);

        return array_merge($base, [
            'content' => $this->content,
            'meta_title' => $this->meta_title ?: $this->title,
            'meta_description' => $this->meta_description ?: $this->excerpt,
            'seo_keywords' => array_values(array_filter($this->seo_keywords ?? [], fn ($v) => is_string($v) && trim($v) !== '')),
        ]);
    }
}
