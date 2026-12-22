<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\ReviewResource;
use App\Services\ApiCache;
use App\Services\ReviewService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function __construct(
        private readonly ReviewService $reviewService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tourId = $request->query('tour_id');
        $parsedTourId = is_numeric($tourId) ? (int) $tourId : null;
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            'reviews:' . ($parsedTourId !== null ? (string) $parsedTourId : 'all') . ':' . $hostKey,
            fn (): array => [
                'data' => ReviewResource::collection(
                    $this->reviewService->getActiveReviews($parsedTourId)
                )->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
