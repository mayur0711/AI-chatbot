<?php

namespace App\Contracts\Ai;

interface AiProviderInterface
{
    public function createVectorStore(string $name): string;

    public function uploadFile(string $absolutePath, string $filename): string;

    /**
     * @return array{id: string, status: string}
     */
    public function attachFileToVectorStore(string $vectorStoreId, string $fileId): array;

    public function getVectorStoreFileStatus(string $vectorStoreId, string $fileId): string;

    public function removeFileFromVectorStore(string $vectorStoreId, string $fileId): void;

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{model?: string, max_output_tokens?: int, max_num_results?: int}  $options
     */
    public function generateResponse(
        string $systemPrompt,
        array $messages,
        ?string $vectorStoreId = null,
        array $options = [],
    ): AiResponseResult;

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array{model?: string, max_output_tokens?: int, max_num_results?: int}  $options
     * @param  callable(string): void|null  $onDelta
     */
    public function streamResponse(
        string $systemPrompt,
        array $messages,
        ?string $vectorStoreId = null,
        array $options = [],
        ?callable $onDelta = null,
    ): AiResponseResult;
}
