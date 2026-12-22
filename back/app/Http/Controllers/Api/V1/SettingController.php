<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\SettingResource;
use App\Services\ApiCache;
use App\Services\SettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingService $settingService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            "settings:singleton:{$hostKey}",
            fn (): array => [
                'data' => (new SettingResource($this->settingService->getSettings()))->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
