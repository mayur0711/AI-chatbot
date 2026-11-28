<?php

namespace App\Services\Chat;

use App\Models\Chatbot;

class MessageActionResolver
{
    /**
     * Build contextual CTA actions and follow-up quick replies for an assistant reply.
     *
     * @return array{actions: list<array<string, string>>, quick_replies: list<string>}
     */
    public function resolve(string $visitorText, string $assistantText, Chatbot $chatbot): array
    {
        $combined = mb_strtolower($visitorText.' '.$assistantText);
        $actions = [];

        if (preg_match('/\b(quote|pricing|price|cost|budget|project|build|shopify|store|website|redesign|hire|start|proposal)\b/i', $combined) === 1) {
            $actions[] = [
                'type' => 'lead_form',
                'label' => 'Request a Quote',
            ];
        }

        $contactUrl = $chatbot->setting?->official_contact_url;
        if (is_string($contactUrl) && $contactUrl !== '' && preg_match('/\b(contact|call|book|consult|support|team|reach|demo)\b/i', $combined) === 1) {
            $actions[] = [
                'type' => 'link',
                'label' => 'Contact Our Team',
                'url' => $contactUrl,
            ];
        }

        $quickReplies = match (true) {
            preg_match('/\b(shopify|ecommerce|e-commerce|store|checkout|theme|app)\b/i', $combined) === 1 => [
                'What is the typical timeline?',
                'Do you handle store migrations?',
                'How can I request a quote?',
            ],
            preg_match('/\b(marketing|seo|ads|ppc|social|traffic|growth)\b/i', $combined) === 1 => [
                'Which marketing channels do you cover?',
                'How do you measure ROI?',
                'How can we get started?',
            ],
            preg_match('/\b(support|maintenance|retainer|bug|speed|optimization)\b/i', $combined) === 1 => [
                'Do you offer ongoing retainers?',
                'How do we start a support request?',
            ],
            default => [
                'What services do you offer?',
                'How can I start a project?',
            ],
        };

        return [
            'actions' => array_slice($actions, 0, 2),
            'quick_replies' => array_slice($quickReplies, 0, 3),
        ];
    }
}
