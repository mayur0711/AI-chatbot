<?php

namespace App\Services;

class LeadScoringService
{
    /**
     * Score a lead from 0 to 100 and assign a qualification tier (`hot`, `warm`, `general`).
     *
     * @param  array<string, mixed>  $data
     * @return array{score: int, tier: string, reasons: list<string>}
     */
    public function score(array $data): array
    {
        $score = 0;
        $reasons = [];

        if (! empty(trim((string) ($data['phone'] ?? '')))) {
            $score += 15;
            $reasons[] = 'Direct phone provided (+15)';
        }

        if (! empty(trim((string) ($data['business_name'] ?? ''))) || ! empty(trim((string) ($data['website_url'] ?? '')))) {
            $score += 10;
            $reasons[] = 'Business or website URL provided (+10)';
        }

        $serviceText = mb_strtolower(trim((string) ($data['interested_service'] ?? '')).' '.trim((string) ($data['requirements'] ?? '')));

        if (preg_match('/\b(shopify\s*plus|custom\s*app|migration|redesign|saas|erp|crm|shopify|ecommerce|e-commerce)\b/i', $serviceText) === 1) {
            $score += 25;
            $reasons[] = 'High-value build/migration intent (+25)';
        } elseif (preg_match('/\b(seo|marketing|ads|ppc|retainer|maintenance|growth)\b/i', $serviceText) === 1) {
            $score += 15;
            $reasons[] = 'Growth / retainer service intent (+15)';
        }

        if (mb_strlen(trim((string) ($data['requirements'] ?? ''))) >= 60) {
            $score += 10;
            $reasons[] = 'Detailed project brief (+10)';
        }

        $budgetText = mb_strtolower(trim((string) ($data['budget_range'] ?? '')).' '.$serviceText);
        if (trim((string) ($data['budget_range'] ?? '')) !== '' || preg_match('/(\$\s*\d|\b\d{4,}\b|\bbudget\b|\benterprise\b)/i', $budgetText) === 1) {
            $score += 20;
            $reasons[] = 'Budget signal detected (+20)';
        }

        $timelineText = mb_strtolower(trim((string) ($data['expected_timeline'] ?? '')).' '.$serviceText);
        if (trim((string) ($data['expected_timeline'] ?? '')) !== '' || preg_match('/\b(asap|urgent|immediately|this\s+week|this\s+month|2\s+weeks|1\s+month|next\s+month)\b/i', $timelineText) === 1) {
            $score += 20;
            $reasons[] = 'Near-term timeline signal (+20)';
        }

        $score = min(100, $score);

        $tier = match (true) {
            $score >= 60 => 'hot',
            $score >= 30 => 'warm',
            default => 'general',
        };

        return [
            'score' => $score,
            'tier' => $tier,
            'reasons' => $reasons,
        ];
    }
}
