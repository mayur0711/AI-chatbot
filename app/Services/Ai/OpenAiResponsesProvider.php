<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProviderInterface;
use App\Contracts\Ai\AiResponseResult;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiResponsesProvider implements AiProviderInterface
{
    private function client(int $timeout = 30): PendingRequest
    {
        $apiKey = (string) config('services.openai.api_key');
        if ($apiKey === '') {
            throw new RuntimeException('OpenAI API key is not configured.');
        }

        $baseUrl = rtrim((string) config('services.openai.base_url', 'https://api.openai.com/v1'), '/');

        return Http::baseUrl($baseUrl)
            ->withToken($apiKey)
            ->timeout($timeout)
            ->connectTimeout(10)
            ->acceptJson();
    }

    public function createVectorStore(string $name): string
    {
        $response = $this->client()->post('/vector_stores', [
            'name' => $name,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Failed to create OpenAI Vector Store (HTTP '.$response->status().').');
        }

        $id = (string) $response->json('id');
        if ($id === '') {
            throw new RuntimeException('OpenAI Vector Store response missing id.');
        }

        return $id;
    }

    public function uploadFile(string $absolutePath, string $filename): string
    {
        if (! is_file($absolutePath) || ! is_readable($absolutePath)) {
            throw new RuntimeException('Knowledge file not found for OpenAI upload.');
        }

        $handle = fopen($absolutePath, 'rb');
        if ($handle === false) {
            throw new RuntimeException('Unable to open knowledge file for upload.');
        }

        try {
            $response = $this->client(60)
                ->attach('file', $handle, $filename)
                ->post('/files', [
                    'purpose' => 'assistants',
                ]);
        } finally {
            fclose($handle);
        }

        if ($response->failed()) {
            throw new RuntimeException('Failed to upload file to OpenAI (HTTP '.$response->status().').');
        }

        $id = (string) $response->json('id');
        if ($id === '') {
            throw new RuntimeException('OpenAI file upload response missing id.');
        }

        return $id;
    }

    public function attachFileToVectorStore(string $vectorStoreId, string $fileId): array
    {
        $response = $this->client()->post("/vector_stores/{$vectorStoreId}/files", [
            'file_id' => $fileId,
        ]);

        if ($response->failed()) {
            throw new RuntimeException('Failed to attach file to Vector Store (HTTP '.$response->status().').');
        }

        return [
            'id' => (string) $response->json('id', $fileId),
            'status' => (string) $response->json('status', 'in_progress'),
        ];
    }

    public function getVectorStoreFileStatus(string $vectorStoreId, string $fileId): string
    {
        $response = $this->client()
            ->retry(2, 300, throw: false)
            ->get("/vector_stores/{$vectorStoreId}/files/{$fileId}");

        if ($response->failed()) {
            throw new RuntimeException('Failed to poll Vector Store file status (HTTP '.$response->status().').');
        }

        return (string) $response->json('status', 'in_progress');
    }

    public function removeFileFromVectorStore(string $vectorStoreId, string $fileId): void
    {
        $response = $this->client()->delete("/vector_stores/{$vectorStoreId}/files/{$fileId}");

        if ($response->failed() && $response->status() !== 404) {
            throw new RuntimeException('Failed to remove file from Vector Store (HTTP '.$response->status().').');
        }
    }

    public function generateResponse(
        string $systemPrompt,
        array $messages,
        ?string $vectorStoreId = null,
        array $options = [],
    ): AiResponseResult {
        $model = (string) ($options['model'] ?? config('services.openai.model', 'gpt-4o-mini'));
        $maxOutputTokens = (int) ($options['max_output_tokens'] ?? config('services.openai.max_output_tokens', 800));
        $maxNumResults = (int) ($options['max_num_results'] ?? config('services.openai.file_search_max_results', 10));
        $timeout = (int) config('services.openai.timeout', 30);

        $input = [];
        foreach ($messages as $msg) {
            $role = $msg['role'] === 'assistant' ? 'assistant' : 'user';
            $input[] = [
                'role' => $role,
                'content' => $msg['content'],
            ];
        }

        $payload = [
            'model' => $model,
            'instructions' => $systemPrompt,
            'input' => $input,
            'max_output_tokens' => $maxOutputTokens,
        ];

        if ($vectorStoreId !== null && $vectorStoreId !== '') {
            $payload['tools'] = [[
                'type' => 'file_search',
                'vector_store_ids' => [$vectorStoreId],
                'max_num_results' => $maxNumResults,
            ]];
        }

        $response = $this->client($timeout)
            ->retry(2, 400, fn ($exception) => $exception->getCode() >= 500 || $exception->getCode() === 429, throw: false)
            ->post('/responses', $payload);

        if ($response->failed()) {
            throw new RuntimeException('AI provider request failed (HTTP '.$response->status().').');
        }

        $data = $response->json();
        $text = $this->extractOutputText($data);
        $fileSearchCalls = $this->countFileSearchCalls($data);

        return new AiResponseResult(
            text: $text,
            model: (string) ($data['model'] ?? $model),
            inputTokens: (int) ($data['usage']['input_tokens'] ?? 0),
            outputTokens: (int) ($data['usage']['output_tokens'] ?? 0),
            fileSearchCalls: $fileSearchCalls,
            sourceLabels: [],
            responseId: $data['id'] ?? null,
        );
    }

    private function extractOutputText(array $data): string
    {
        if (! empty($data['output_text']) && is_string($data['output_text'])) {
            return trim($data['output_text']);
        }

        $parts = [];
        foreach ($data['output'] ?? [] as $item) {
            if (($item['type'] ?? null) !== 'message') {
                continue;
            }
            foreach ($item['content'] ?? [] as $content) {
                if (($content['type'] ?? null) === 'output_text' && ! empty($content['text'])) {
                    $parts[] = $content['text'];
                }
            }
        }

        return trim(implode("\n", $parts));
    }

    private function countFileSearchCalls(array $data): int
    {
        $count = 0;
        foreach ($data['output'] ?? [] as $item) {
            if (($item['type'] ?? null) === 'file_search_call') {
                $count++;
            }
        }

        return $count;
    }
}
