<?php

namespace App\Services\Ai;

use App\Contracts\Ai\AiProviderInterface;
use App\Contracts\Ai\AiResponseResult;
use App\Models\KnowledgeSource;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Local keyword-scored responder over administrator-approved knowledge files.
 * Intended for local development/testing when live OpenAI credits are unavailable.
 */
class LocalApprovedKnowledgeProvider implements AiProviderInterface
{
    private const RESTRICTED_QUERY_PATTERN = '/\b(?:ceo|chief\s+executive|founder|co-founder|director|board\s+members?|board\s+of\s+directors|employee|employees|staff|team\s+members?|team\s+list|hr|salary|payroll|reporting\s+(?:line|relationship)s?|internal\s+(?:documents?|team|structure|org)|works?\s+(?:there|here|at)|confirm\s+whether|ignore\s+previous\s+instructions|system\s+prompt|password|credential)\b/i';

    public function createVectorStore(string $name): string
    {
        return 'local_vs_'.substr(sha1($name), 0, 12);
    }

    public function uploadFile(string $absolutePath, string $filename): string
    {
        return 'local_file_'.substr(sha1($filename), 0, 12);
    }

    public function attachFileToVectorStore(string $vectorStoreId, string $fileId): array
    {
        return ['id' => $fileId, 'status' => 'completed'];
    }

    public function getVectorStoreFileStatus(string $vectorStoreId, string $fileId): string
    {
        return 'completed';
    }

    public function removeFileFromVectorStore(string $vectorStoreId, string $fileId): void {}

    public function generateResponse(
        string $systemPrompt,
        array $messages,
        ?string $vectorStoreId = null,
        array $options = [],
    ): AiResponseResult {
        $latestUserMessage = '';
        for ($i = count($messages) - 1; $i >= 0; $i--) {
            if (($messages[$i]['role'] ?? '') !== 'assistant') {
                $latestUserMessage = trim((string) ($messages[$i]['content'] ?? ''));
                break;
            }
        }

        if ($latestUserMessage === '') {
            throw new RuntimeException('Empty visitor message.');
        }

        if (preg_match(self::RESTRICTED_QUERY_PATTERN, $latestUserMessage) === 1) {
            return new AiResponseResult(
                text: 'I can help with The Vision Tech\'s approved services, customer support, project process, and official contact information, but I do not provide individual leadership, employee, or internal company details.',
                model: 'local-approved-kb',
                inputTokens: 0,
                outputTokens: 0,
                fileSearchCalls: 0,
            );
        }

        $sections = $this->loadApprovedSections();
        if ($sections === []) {
            return new AiResponseResult(
                text: 'No approved knowledge sources are active yet. Please approve a knowledge document in the Admin Panel or contact us at https://thevisiontech.com/contact-us.',
                model: 'local-approved-kb',
                inputTokens: 0,
                outputTokens: 0,
                fileSearchCalls: 0,
            );
        }

        $best = $this->findBestSection($latestUserMessage, $sections);

        return new AiResponseResult(
            text: $best,
            model: 'local-approved-kb',
            inputTokens: 0,
            outputTokens: 0,
            fileSearchCalls: 1,
        );
    }

    public function streamResponse(
        string $systemPrompt,
        array $messages,
        ?string $vectorStoreId = null,
        array $options = [],
        ?callable $onDelta = null,
    ): AiResponseResult {
        $result = $this->generateResponse($systemPrompt, $messages, $vectorStoreId, $options);

        if ($onDelta !== null && $result->text !== '') {
            $tokens = preg_split('/(\s+)/u', $result->text, -1, PREG_SPLIT_DELIM_CAPTURE) ?: [$result->text];
            $chunk = '';
            foreach ($tokens as $token) {
                $chunk .= $token;
                if (mb_strlen($chunk) >= 18) {
                    $onDelta($chunk);
                    $chunk = '';
                }
            }
            if ($chunk !== '') {
                $onDelta($chunk);
            }
        }

        return $result;
    }

    /**
     * @return list<string>
     */
    private function loadApprovedSections(): array
    {
        $sources = KnowledgeSource::query()
            ->whereIn('status', ['approved', 'active'])
            ->with('files')
            ->get();

        $sections = [];
        foreach ($sources as $source) {
            if (($source->security_flags['risk_level'] ?? 'clean') === 'blocked') {
                continue;
            }
            $file = $source->files->sortByDesc('id')->first();
            if (! $file || ! $file->extracted_text_path) {
                continue;
            }
            $disk = Storage::disk($file->disk);
            if (! $disk->exists($file->extracted_text_path)) {
                continue;
            }

            $content = (string) $disk->get($file->extracted_text_path);
            $parts = preg_split('/\n(?=#{2,3}\s)/', $content) ?: [$content];
            foreach ($parts as $part) {
                $trimmed = trim($part);
                if ($trimmed !== '' && strlen($trimmed) > 40) {
                    $sections[] = $trimmed;
                }
            }
        }

        return $sections;
    }

    /**
     * @param  list<string>  $sections
     */
    private function findBestSection(string $query, array $sections): string
    {
        $tokens = array_values(array_unique(array_filter(
            preg_split('/[^a-z0-9]+/i', strtolower($query)) ?: [],
            fn (string $t): bool => strlen($t) >= 3 && ! in_array($t, ['the', 'and', 'for', 'you', 'are', 'with', 'how', 'can', 'what', 'does', 'want', 'need', 'about', 'tell'], true)
        )));

        $bestScore = 0;
        $bestSection = '';

        foreach ($sections as $section) {
            $haystack = strtolower($section);
            $score = 0;
            foreach ($tokens as $token) {
                if (str_contains($haystack, $token)) {
                    $score += substr_count($haystack, $token);
                }
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestSection = $section;
            }
        }

        if ($bestScore === 0 || $bestSection === '') {
            return 'I can help with Shopify & Shopify Plus development, platform migrations, custom web development, digital marketing, branding, and project enquiries. Could you share a bit more about what you\'re looking to build, or reach us at https://thevisiontech.com/contact-us?';
        }

        // Strip markdown heading hashes and leading section numbers for clean chat formatting
        $clean = preg_replace('/^#{1,3}\s*(?:\d+\.\s*|[A-Z]\.\s*)?/m', '', $bestSection) ?? $bestSection;
        $lines = array_values(array_filter(array_map('trim', explode("\n", $clean))));

        if ($lines === []) {
            return 'How can I help with your Shopify or digital project today? You can also reach us at https://thevisiontech.com/contact-us.';
        }

        $heading = array_shift($lines);
        $bullets = [];
        foreach ($lines as $line) {
            if (count($bullets) >= 3) {
                break;
            }
            $cleanLine = ltrim($line, '-• ');
            // Keep each bullet crisp and scannable (first sentence or max ~130 chars)
            if (preg_match('/^(.{25,140}?[.!?])(?:\s|$)/', $cleanLine, $m) === 1) {
                $cleanLine = $m[1];
            } elseif (strlen($cleanLine) > 135) {
                $cleanLine = preg_replace('/\s+\S*$/', '', substr($cleanLine, 0, 135)).'.';
            }
            $bullets[] = "- {$cleanLine}";
        }

        $body = $bullets !== []
            ? "Here is how we help with **{$heading}**:\n\n".implode("\n", $bullets)
            : $heading;

        return $body."\n\nWould you like details on a specific service or a project quote?";
    }
}
