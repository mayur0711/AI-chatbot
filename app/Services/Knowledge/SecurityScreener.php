<?php

namespace App\Services\Knowledge;

class SecurityScreener
{
    /**
     * Patterns that indicate credentials or secrets (hard block from approval).
     *
     * @var array<string, string>
     */
    private const BLOCKED_PATTERNS = [
        'private_key' => '/-----BEGIN\s+(?:RSA|EC|OPENSSH|PRIVATE)\s+KEY-----/i',
        'openai_key' => '/\bsk-(?:proj-)?[A-Za-z0-9_-]{20,}\b/',
        'aws_access_key' => '/\bAKIA[0-9A-Z]{16}\b/',
        'env_secret' => '/\b(?:DB_PASSWORD|OPENAI_API_KEY|APP_KEY|AWS_SECRET_ACCESS_KEY)\s*=\s*\S+/i',
    ];

    /**
     * Patterns that indicate potentially restricted HR, leadership, or internal content (requires manual review).
     *
     * @var array<string, string>
     */
    private const REVIEW_PATTERNS = [
        'leadership_title' => '/\b(?:chief\s+executive\s+officer|ceo|co-founder|founder|board\s+of\s+directors|board\s+member|managing\s+director)\b/i',
        'hr_internal' => '/\b(?:employee\s+directory|staff\s+roster|org\s+chart|reporting\s+line|payroll|salary\s+band|hr\s+policy|internal\s+memo|meeting\s+notes)\b/i',
        'confidential_marker' => '/\b(?:strictly\s+confidential|internal\s+use\s+only|do\s+not\s+distribute)\b/i',
    ];

    /**
     * @return array{risk_level: string, flags: list<array{rule: string, severity: string, excerpt: string}>}
     */
    public function screen(string $text): array
    {
        $flags = [];
        $hasBlocked = false;

        foreach (self::BLOCKED_PATTERNS as $rule => $pattern) {
            if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE) === 1) {
                $hasBlocked = true;
                $flags[] = [
                    'rule' => $rule,
                    'severity' => 'blocked',
                    'excerpt' => $this->redactExcerpt($match[0][0]),
                ];
            }
        }

        foreach (self::REVIEW_PATTERNS as $rule => $pattern) {
            if (preg_match($pattern, $text, $match, PREG_OFFSET_CAPTURE) === 1) {
                $flags[] = [
                    'rule' => $rule,
                    'severity' => 'review_required',
                    'excerpt' => $this->safeContext($text, (int) $match[0][1]),
                ];
            }
        }

        $riskLevel = match (true) {
            $hasBlocked => 'blocked',
            $flags !== [] => 'review_required',
            default => 'clean',
        };

        return [
            'risk_level' => $riskLevel,
            'flags' => $flags,
        ];
    }

    private function redactExcerpt(string $secret): string
    {
        $len = strlen($secret);
        if ($len <= 8) {
            return '[REDACTED]';
        }

        return substr($secret, 0, 4).'…[REDACTED]';
    }

    private function safeContext(string $text, int $offset): string
    {
        $start = max(0, $offset - 30);
        $snippet = substr($text, $start, 90);

        return trim(preg_replace('/\s+/', ' ', $snippet) ?? $snippet);
    }
}
