<?php

namespace App\Services;

use App\Models\Post;
use Illuminate\Database\Eloquent\Collection;

final class PostService
{
    /**
     * @return Collection<int, Post>
     */
    public function getPublishedPosts(?string $category = null): Collection
    {
        return Post::query()
            ->with('media')
            ->published()
            ->when(
                filled($category) && $category !== 'all',
                fn ($query) => $query->where('category', $category)
            )
            ->ordered()
            ->get();
    }

    public function findPublishedBySlug(string $slug): Post
    {
        return Post::query()
            ->with('media')
            ->published()
            ->where('slug', $slug)
            ->firstOrFail();
    }
}
