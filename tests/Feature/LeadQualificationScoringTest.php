<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Chatbot;
use App\Services\LeadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LeadQualificationScoringTest extends TestCase
{
    use RefreshDatabase;

    public function test_leads_are_scored_into_hot_warm_and_general_tiers(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();
        $service = app(LeadService::class);

        $hotLead = $service->createLead($chatbot, [
            'name' => 'Alex Store',
            'email' => 'alex@example.com',
            'phone' => '+1 555 0100',
            'business_name' => 'Alex Apparel',
            'interested_service' => 'Shopify Plus',
            'requirements' => 'Looking to migrate our 10k SKU store to Shopify Plus with custom checkout scripts.',
            'budget_range' => '$15,000',
            'expected_timeline' => 'This month',
            'consent_accepted' => true,
            'consent_text' => 'I consent.',
        ]);

        $this->assertSame('hot', $hotLead->qualification_tier);
        $this->assertGreaterThanOrEqual(60, $hotLead->qualification_score);
        $this->assertNotEmpty($hotLead->qualification_reasons);

        $warmLead = $service->createLead($chatbot, [
            'name' => 'Sam Growth',
            'email' => 'sam@example.com',
            'phone' => '+1 555 0200',
            'interested_service' => 'Digital Marketing',
            'requirements' => 'Need SEO help.',
            'consent_accepted' => true,
            'consent_text' => 'I consent.',
        ]);

        $this->assertSame('warm', $warmLead->qualification_tier);
        $this->assertGreaterThanOrEqual(30, $warmLead->qualification_score);
        $this->assertLessThan(60, $warmLead->qualification_score);

        $generalLead = $service->createLead($chatbot, [
            'name' => 'Pat Info',
            'email' => 'pat@example.com',
            'interested_service' => 'General Enquiry',
            'requirements' => 'Just saying hi.',
            'consent_accepted' => true,
            'consent_text' => 'I consent.',
        ]);

        $this->assertSame('general', $generalLead->qualification_tier);
        $this->assertLessThan(30, $generalLead->qualification_score);

        $admin = Admin::factory()->create();
        $this->actingAs($admin, 'admin')
            ->get(route('admin.leads', ['tier' => 'hot']))
            ->assertOk()
            ->assertSee('Alex Store')
            ->assertDontSee('Pat Info');

        $this->actingAs($admin, 'admin')
            ->get(route('admin.leads.show', $hotLead))
            ->assertOk()
            ->assertSee('Qualification Score')
            ->assertSee("Hot · {$hotLead->qualification_score}/100");
    }
}
