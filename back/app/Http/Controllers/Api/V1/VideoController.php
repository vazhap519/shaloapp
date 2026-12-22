<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\VideoResource;
use App\Services\ApiCache;
use App\Services\VideoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class VideoController extends Controller
{
    public function __construct(
        private readonly VideoService $videoService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $tourId = $request->query('tour_id');
        $parsedTourId = is_numeric($tourId) ? (int) $tourId : null;
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            'videos:' . ($parsedTourId !== null ? (string) $parsedTourId : 'all') . ':' . $hostKey,
            fn (): array => [
                'data' => VideoResource::collection(
                    $this->videoService->getActiveVideos($parsedTourId)
                )->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
