<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TourListResource;
use App\Http\Resources\Api\V1\TourResource;
use App\Models\Tour;
use App\Services\ApiCache;
use App\Services\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tourService,
    ) {}

    public function index(Request $request): JsonResponse|Response
    {
        $category = $request->query('category');

        if (is_string($category) && $category !== '' &&
            ! in_array($category, ['all', 'wine', 'mountain', 'oneday', 'multiday'], true)) {
            return response()->json(['data' => []]);
        }

        if ($category !== null && ! is_string($category)) {
            return response()->json(['data' => []]);
        }
        $normalizedCategory = is_string($category) && $category !== '' && $category !== 'all' ? $category : 'all';
        $hostKey = md5($request->getSchemeAndHttpHost());

        if ($request->query('view') === 'footer') {
            return ApiCache::listResponse(
                "tours:footer:{$normalizedCategory}:{$hostKey}",
                fn (): array => [
                    'data' => Tour::query()->active()->ordered()
                        ->when($normalizedCategory !== 'all', fn ($q) => $q->where('category', $normalizedCategory))
                        ->limit(4)->toBase()->get(['id', 'slug', 'title']),
                ]
            );
        }

        return ApiCache::listResponse(
            "tours:list:{$normalizedCategory}:{$hostKey}",
            fn (): array => [
                'data' => TourListResource::collection(
                    $this->tourService->getActiveTours($normalizedCategory === 'all' ? null : $normalizedCategory)
                )->resolve($request),
            ]
        );
    }

    public function show(Request $request, string $slug): JsonResponse
    {
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            "tours:slug:{$slug}:{$hostKey}",
            fn (): array => [
                'data' => (new TourResource($this->tourService->findActiveBySlug($slug)))->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
