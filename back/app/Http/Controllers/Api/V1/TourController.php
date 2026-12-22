<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\TourListResource;
use App\Http\Resources\Api\V1\TourResource;
use App\Services\ApiCache;
use App\Services\TourService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TourController extends Controller
{
    public function __construct(
        private readonly TourService $tourService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $category = $request->query('category');
        $normalizedCategory = is_string($category) && $category !== '' && $category !== 'all' ? $category : 'all';
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            "tours:list:{$normalizedCategory}:{$hostKey}",
            fn (): array => [
                'data' => TourListResource::collection(
                    $this->tourService->getActiveTours($normalizedCategory === 'all' ? null : $normalizedCategory)
                )->resolve($request),
            ]
        );

        return response()->json($payload);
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
