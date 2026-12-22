<?php

namespace App\Http\Resources\Api\V1;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin \App\Models\Inquiry */
class InquiryResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'contact_info' => $this->contact_info,
            'tour_id' => $this->tour_id,
            'message' => $this->message,
            'preferred_channel' => $this->preferred_channel,
            'preferred_date' => $this->preferred_date,
            'guests_count' => $this->guests_count,
            'status' => $this->status,
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
