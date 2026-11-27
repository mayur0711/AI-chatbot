<?php

namespace App\Services\Chat;

use App\Models\Chatbot;
use App\Models\Visitor;
use Illuminate\Support\Str;

class VisitorSessionService
{
    public const DEFAULT_TTL_DAYS = 30;

    /**
     * @return array{visitor: Visitor, plain_token: string}
     */
    public function issue(Chatbot $chatbot): array
    {
        $plainToken = 'vt_'.bin2hex(random_bytes(32));
        $hash = $this->hashToken($plainToken);
        $now = now('UTC');

        $visitor = Visitor::create([
            'chatbot_id' => $chatbot->id,
            'visitor_token_hash' => $hash,
            'first_seen_at' => $now,
            'last_seen_at' => $now,
            'expires_at' => $now->copy()->addDays(self::DEFAULT_TTL_DAYS),
        ]);

        return [
            'visitor' => $visitor,
            'plain_token' => $plainToken,
        ];
    }

    public function resolve(string $plainToken, ?Chatbot $chatbot = null): ?Visitor
    {
        $token = trim($plainToken);
        if ($token === '' || ! Str::startsWith($token, 'vt_')) {
            return null;
        }

        $query = Visitor::query()->where('visitor_token_hash', $this->hashToken($token));
        if ($chatbot !== null) {
            $query->where('chatbot_id', $chatbot->id);
        }

        $visitor = $query->first();
        if (! $visitor) {
            return null;
        }

        $now = now('UTC');
        if ($visitor->expires_at && $visitor->expires_at->lte($now)) {
            return null;
        }

        // Sliding renewal on valid activity
        $visitor->forceFill([
            'last_seen_at' => $now,
            'expires_at' => $now->copy()->addDays(self::DEFAULT_TTL_DAYS),
        ])->save();

        return $visitor;
    }

    public function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }
}
