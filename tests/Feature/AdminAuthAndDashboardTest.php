<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminAuthAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_anonymous_users_are_redirected_from_admin_pages(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/users')->assertRedirect('/admin/login');
        $this->get('/admin/activity-logs')->assertRedirect('/admin/login');
        $this->get('/admin/security')->assertRedirect('/admin/login');
    }

    public function test_active_admin_can_sign_in_and_sign_out_with_audit_logs(): void
    {
        $admin = Admin::factory()->create([
            'email' => 'ops@thevisiontech.com',
            'password' => Hash::make('StrongPass123!'),
            'role' => AdminRole::Admin,
        ]);

        $this->withSession(['admin_login_challenge_answer' => 11])
            ->post('/admin/login', [
                'email' => 'ops@thevisiontech.com',
                'password' => 'StrongPass123!',
                'verification_answer' => 11,
            ])->assertRedirect('/admin');

        $this->assertAuthenticatedAs($admin, 'admin');
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'admin.login',
        ]);

        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'admin.logout',
        ]);
    }

    public function test_inactive_admin_cannot_sign_in(): void
    {
        Admin::factory()->inactive()->create([
            'email' => 'disabled@thevisiontech.com',
            'password' => Hash::make('StrongPass123!'),
        ]);

        $this->withSession(['admin_login_challenge_answer' => 10])
            ->post('/admin/login', [
                'email' => 'disabled@thevisiontech.com',
                'password' => 'StrongPass123!',
                'verification_answer' => 10,
            ])->assertSessionHasErrors('email');

        $this->assertGuest('admin');
    }

    public function test_login_is_throttled_after_five_failed_attempts(): void
    {
        Admin::factory()->create([
            'email' => 'locked@thevisiontech.com',
            'password' => Hash::make('StrongPass123!'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->withSession(['admin_login_challenge_answer' => 7])
                ->post('/admin/login', [
                    'email' => 'locked@thevisiontech.com',
                    'password' => 'WrongPassword!',
                    'verification_answer' => 7,
                ])->assertSessionHasErrors('email');
        }

        $response = $this->withSession(['admin_login_challenge_answer' => 7])
            ->post('/admin/login', [
                'email' => 'locked@thevisiontech.com',
                'password' => 'StrongPass123!',
                'verification_answer' => 7,
            ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest('admin');
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'admin.login_throttled',
        ]);
    }

    public function test_standard_administrator_cannot_access_super_admin_routes(): void
    {
        $admin = Admin::factory()->create(['role' => AdminRole::Admin]);

        $this->actingAs($admin, 'admin')
            ->get('/admin')
            ->assertOk()
            ->assertSee('No conversations recorded yet')
            ->assertDontSee('Admin Users');

        $this->actingAs($admin, 'admin')
            ->get('/admin/conversations')
            ->assertOk();

        $this->actingAs($admin, 'admin')
            ->get('/admin/users')
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->post('/admin/users', [
                'name' => 'Unauthorized',
                'email' => 'unauth@thevisiontech.com',
                'password' => 'StrongPass123!',
                'role' => AdminRole::Admin->value,
            ])
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->get('/admin/activity-logs')
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->get('/admin/security')
            ->assertForbidden();

        $this->actingAs($admin, 'admin')
            ->get('/admin/integrations')
            ->assertForbidden();
    }

    public function test_super_administrator_can_create_and_toggle_admin_users_with_audit_logging(): void
    {
        $superAdmin = Admin::factory()->superAdmin()->create();

        $this->actingAs($superAdmin, 'admin')
            ->get('/admin/users')
            ->assertOk();

        $this->actingAs($superAdmin, 'admin')
            ->post('/admin/users', [
                'name' => 'Support Lead',
                'email' => 'support@thevisiontech.com',
                'password' => 'StrongPass123!',
                'role' => AdminRole::Admin->value,
            ])
            ->assertRedirect('/admin/users');

        $created = Admin::where('email', 'support@thevisiontech.com')->firstOrFail();
        $this->assertTrue($created->is_active);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'admin.user_created',
            'target_id' => $created->id,
        ]);

        $this->actingAs($superAdmin, 'admin')
            ->patch("/admin/users/{$created->id}/toggle-active")
            ->assertRedirect('/admin/users');

        $this->assertFalse($created->fresh()->is_active);
        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $superAdmin->id,
            'action' => 'admin.user_status_toggled',
            'target_id' => $created->id,
        ]);
    }
}
