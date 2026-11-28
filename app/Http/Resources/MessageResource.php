<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MessageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'role' => $this->role,
            'content' => $this->content,
            'status' => $this->status,
            'response_time_ms' => $this->response_time_ms,
            'source_labels' => $this->source_labels,
            'created_at' => $this->created_at?->toIso8601String(),
            'feedback' => $this->whenLoaded('feedback', fn() => new ChatFeedbackResource($this->feedback)),
        ];
    }
}