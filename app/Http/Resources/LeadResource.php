<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LeadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'business_name' => $this->business_name,
            'website_url' => $this->website_url,
            'interested_service' => $this->interested_service,
            'budget_range' => $this->budget_range,
            'expected_timeline' => $this->expected_timeline,
            'status' => $this->status,
            'source' => $this->source,
            'created_at' => $this->created_at?->toIso8601String(),
            'conversation_id' => $this->conversation?->public_id,
        ];
    }
}