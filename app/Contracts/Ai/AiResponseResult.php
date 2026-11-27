<?php

namespace App\Contracts\Ai;

readonly class AiResponseResult
{
    /**
     * @param  list<string>  $sourceLabels
     */
    public function __construct(
        public string $text,
        public string $model,
        public int $inputTokens,
        public int $outputTokens,
        public int $fileSearchCalls,
        public array $sourceLabels = [],
        public ?string $responseId = null,
    ) {}
}
