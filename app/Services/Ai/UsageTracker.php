<?php

namespace App\Services\Ai;

use App\Models\ApiUsage;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Message;

class UsageTracker
{
    /**
     * Approximate per-1M token rates (USD) for internal estimation only.
     * Distinct from actual provider invoices.
     *
     * @var array<string, array{input: float, output: float}>
     */
    private const ESTIMATED_RATES_PER_MILLION = [
        'gpt-4o-mini' => ['input' => 0.15, 'output' => 0.60],
        'gpt-4o' => ['input' => 2.50, 'output' => 10.00],
        'gpt-4.1-mini' => ['input' => 0.40, 'output' => 1.60],
    ];

    public function record(
        Chatbot $chatbot,
        string $model,
        string $operation,
        int $inputTokens,
        int $outputTokens,
        int $fileSearchCalls = 0,
        string $status = 'success',
        ?string $errorCode = null,
        ?Conversation $conversation = null,
        ?Message $message = null,
    ): ApiUsage {
        return ApiUsage::create([
            'chatbot_id' => $chatbot->id,
            'conversation_id' => $conversation?->id,
            'message_id' => $message?->id,
            'provider' => 'openai',
            'model' => $model,
            'operation' => $operation,
            'input_tokens' => $inputTokens,
            'output_tokens' => $outputTokens,
            'file_search_calls' => $fileSearchCalls,
            'estimated_cost_usd' => $this->estimateCost($model, $inputTokens, $outputTokens),
            'status' => $status,
            'error_code' => $errorCode,
            'created_at' => now('UTC'),
        ]);
    }

    public function estimateCost(string $model, int $inputTokens, int $outputTokens): float
    {
        $rates = self::ESTIMATED_RATES_PER_MILLION[$model] ?? self::ESTIMATED_RATES_PER_MILLION['gpt-4o-mini'];

        $inputCost = ($inputTokens / 1_000_000) * $rates['input'];
        $outputCost = ($outputTokens / 1_000_000) * $rates['output'];

        return round($inputCost + $outputCost, 6);
    }
}
