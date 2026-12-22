<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\FaqResource;
use App\Services\ApiCache;
use App\Services\FaqService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FaqController extends Controller
{
    public function __construct(
        private readonly FaqService $faqService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $page = $request->query('page');
        $tourId = $request->query('tour_id');
        $parsedPage = is_string($page) && $page !== '' ? $page : null;
        $parsedTourId = is_numeric($tourId) ? (int) $tourId : null;
        $hostKey = md5($request->getSchemeAndHttpHost());

        $payload = ApiCache::remember(
            'faqs:' . ($parsedPage ?? 'all') . ':' . ($parsedTourId !== null ? (string) $parsedTourId : 'none') . ':' . $hostKey,
            fn (): array => [
                'data' => FaqResource::collection(
                    $this->faqService->getActiveFaqs($parsedPage, $parsedTourId)
                )->resolve($request),
            ]
        );

        return response()->json($payload);
    }
}
