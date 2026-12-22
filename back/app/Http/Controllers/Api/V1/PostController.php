<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\PostListResource;
use App\Http\Resources\Api\V1\PostResource;
use App\Services\ApiCache;
use App\Services\PostService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PostController extends Controller
{
    public function __construct(
        private readonly PostService $postService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $category = $request->query('category');
        $normalizedCategory = is_string($category) && $category !== '' && $category !== 'all' ? $category : 'all';
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            "posts:list:{$normalizedCategory}:{$hostKey}",
            fn (): array => [
                'data' => PostListResource::collection(
                    $this->postService->getPublishedPosts($normalizedCategory === 'all' ? null : $normalizedCategory)
                )->resolve($request),
            ]
        );

        return response()->json($payload);
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            "posts:slug:{$slug}:{$hostKey}",
            fn (): array => [
                'data' => (new PostResource($this->postService->findPublishedBySlug($slug)))->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
