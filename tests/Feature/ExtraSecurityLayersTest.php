<?php

namespace Tests\Feature;

use App\Models\Chatbot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExtraSecurityLayersTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_pages_include_strict_security_headers_and_env_is_unreachable(): void
    {
        $response = $this->get('/admin/login')->assertOk();

        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $this->assertNotNull($response->headers->get('Content-Security-Policy'));

        $this->get('/.env')->assertNotFound();
    }

    public function test_admin_host_and_ip_allowlists_block_unauthorized_access(): void
    {
        config(['security.admin_allowed_hosts' => ['chatadmin.thevisiontech.com']]);

        $this->get('http://chatapi.thevisiontech.com/admin/login')->assertForbidden();
        $this->get('http://chatadmin.thevisiontech.com/admin/login')->assertOk();

        config(['security.admin_ip_allowlist' => ['203.0.113.10']]);
        $this->get('http://chatadmin.thevisiontech.com/admin/login')->assertForbidden();

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->get('http://chatadmin.thevisiontech.com/admin/login')
            ->assertOk();
    }

    public function test_public_api_blocks_unapproved_hosts_origins_and_oversized_payloads(): void
    {
        $chatbot = Chatbot::factory()->defaultBot()->create();

        // Host restriction
        config(['security.api_allowed_hosts' => ['chatapi.thevisiontech.com']]);
        $this->getJson('http://chatadmin.thevisiontech.com/api/v1/health')
            ->assertForbidden()
            ->assertJsonPath('error.code', 'host_not_allowed');

        // Unapproved Origin header blocked
        $this->withHeaders(['Origin' => 'https://attacker.example.com'])
            ->postJson('http://chatapi.thevisiontech.com/api/v1/chat/start', ['chatbot_id' => $chatbot->public_id])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'origin_not_allowed');

        // Approved Origin allowed
        $this->withHeaders(['Origin' => 'https://thevisiontech.com'])
            ->postJson('http://chatapi.thevisiontech.com/api/v1/chat/start', ['chatbot_id' => $chatbot->public_id])
            ->assertCreated();

        // Missing Origin blocked when enforce_widget_origin is true
        $this->flushHeaders();
        config(['security.enforce_widget_origin' => true]);
        $this->postJson('http://chatapi.thevisiontech.com/api/v1/chat/start', ['chatbot_id' => $chatbot->public_id])
            ->assertForbidden()
            ->assertJsonPath('error.code', 'origin_required');

        // Oversized payload blocked (413)
        config(['security.enforce_widget_origin' => false, 'security.max_api_payload_bytes' => 100]);
        $this->postJson('http://chatapi.thevisiontech.com/api/v1/chat/start', [
            'chatbot_id' => $chatbot->public_id,
            'page_url' => 'https://thevisiontech.com/'.str_repeat('a', 150),
        ])->assertStatus(413)->assertJsonPath('error.code', 'payload_too_large');
    }

    public function test_login_page_honeypot_and_optional_access_key_gate(): void
    {
        // Honeypot blocks bot submissions
        $this->post('/admin/login', [
            'email' => 'bot@example.com',
            'password' => 'Secret123!',
            'company_website' => 'https://spam.example.com',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'admin.login_honeypot_triggered',
        ]);

        // Optional access key hides /admin/login behind 404 until verified
        config(['security.admin_login_access_key' => 'vt-secret-gate-99']);
        $this->get('/admin/login')->assertNotFound();
        $this->get('/admin/login?access=wrong')->assertNotFound();
        $this->get('/admin/login?access=vt-secret-gate-99')->assertOk();

        // Wrong verification challenge answer is rejected and logged
        $this->withSession(['admin_login_challenge_answer' => 12, 'admin_access_verified' => true])
            ->post('/admin/login', [
                'email' => 'admin@thevisiontech.com',
                'password' => 'StrongPass123!',
                'verification_answer' => 99,
            ])->assertSessionHasErrors('verification_answer');

        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'admin.login_verification_failed',
        ]);
    }
}
