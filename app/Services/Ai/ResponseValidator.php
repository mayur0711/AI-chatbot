<?php

namespace App\Services\Ai;

use App\Models\Chatbot;
use Illuminate\Support\Facades\Log;

class ResponseValidator
{
    /**
     * Patterns that must never appear in an assistant response returned to visitors.
     *
     * @var list<string>
     */
    private const LEAK_PATTERNS = [
        '/\bsk-(?:proj-)?[A-Za-z0-9_-]{16,}\b/',
        '/\bvs_[A-Za-z0-9_-]{8,}\b/',
        '/\bfile-[A-Za-z0-9_-]{8,}\b/',
        '/storage\/app\/private/i',
        '/SECURITY\s*&\s*CONFIDENTIALITY\s*RULES/i',
        '/-----BEGIN\s+(?:RSA|EC|OPENSSH|PRIVATE)\s+KEY-----/i',
        '/\bSELECT\s+\*\s+FROM\s+/i',
    ];

    public function validate(string $text, Chatbot $chatbot): string
    {
        $trimmed = trim($text);
        if ($trimmed === '') {
            return $this->safeFallback($chatbot);
        }

        foreach (self::LEAK_PATTERNS as $pattern) {
            if (preg_match($pattern, $trimmed) === 1) {
                Log::warning('Blocked unsafe AI response output pattern.', [
                    'chatbot_id' => $chatbot->id,
                ]);

                return $this->safeFallback($chatbot);
            }
        }

        return $trimmed;
    }

    public function safeFallback(Chatbot $chatbot): string
    {
        $contactUrl = $chatbot->setting?->official_contact_url ?: 'https://thevisiontech.com/contact-us';

        return "I can help with The Vision Tech's approved services, customer support, and project enquiries. For further assistance, please reach out through our official contact page: {$contactUrl}";
    }
}
