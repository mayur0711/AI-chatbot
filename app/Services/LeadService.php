<?php

namespace App\Services;

use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Lead;
use Illuminate\Support\Facades\DB;

class LeadService
{
    public function __construct(
        private readonly AdminActivityLogger $logger,
        private readonly LeadScoringService $scoring,
    ) {}

    public function createLead(Chatbot $chatbot, array $data, ?Conversation $conversation = null): Lead
    {
        $scored = $this->scoring->score($data);

        return Lead::create([
            'chatbot_id' => $chatbot->id,
            'conversation_id' => $conversation?->id,
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'business_name' => $data['business_name'] ?? null,
            'website_url' => $data['website_url'] ?? null,
            'interested_service' => $data['interested_service'],
            'requirements' => $data['requirements'],
            'budget_range' => $data['budget_range'] ?? null,
            'expected_timeline' => $data['expected_timeline'] ?? null,
            'consent_accepted' => (bool) $data['consent_accepted'],
            'consent_text' => $data['consent_text'],
            'consent_version' => $data['consent_version'] ?? 'v1',
            'consented_at' => now('UTC'),
            'status' => 'new',
            'qualification_score' => $scored['score'],
            'qualification_tier' => $scored['tier'],
            'qualification_reasons' => $scored['reasons'],
            'source' => $data['source'] ?? 'widget',
        ]);
    }

    public function updateStatus(Lead $lead, string $status, Admin $admin): Lead
    {
        return DB::transaction(function () use ($lead, $status, $admin): Lead {
            $previous = $lead->status;
            $lead->forceFill(['status' => $status])->save();

            $this->logger->log($admin, 'lead.status_updated', Lead::class, $lead->id, [
                'from' => $previous,
                'to' => $status,
            ]);

            return $lead;
        });
    }
}
