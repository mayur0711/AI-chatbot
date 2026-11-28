<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WebsiteResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'base_url' => $this->base_url,
            'allowed_host' => $this->allowed_host,
            'is_active' => $this->is_active,
            'last_crawled_at' => $this->last_crawled_at?->toIso8601String(),
        ];
    }
}