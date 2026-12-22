<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\StoreInquiryRequest;
use App\Http\Resources\Api\V1\InquiryResource;
use App\Services\InquiryService;
use Illuminate\Http\JsonResponse;

class InquiryController extends Controller
{
    public function __construct(
        private readonly InquiryService $inquiryService,
    ) {}

    public function store(StoreInquiryRequest $request): JsonResponse
    {
        $inquiry = $this->inquiryService->create($request->validated());

        return (new InquiryResource($inquiry))
            ->additional([
                'message' => 'Спасибо! Ваша заявка успешно отправлена. Наш гид свяжется с вами в ближайшее время.',
            ])
            ->response()
            ->setStatusCode(201);
    }
}
