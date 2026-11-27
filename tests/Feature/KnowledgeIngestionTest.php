<?php

namespace Tests\Feature;

use App\Enums\AdminRole;
use App\Models\Admin;
use App\Models\Chatbot;
use App\Models\KnowledgeSource;
use App\Models\KnowledgeStoreAssignment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class KnowledgeIngestionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('knowledge');
    }

    public function test_safe_markdown_document_is_uploaded_extracted_and_approved(): void
    {
        $admin = Admin::factory()->create(['role' => AdminRole::Admin]);
        Chatbot::factory()->defaultBot()->create();

        $file = UploadedFile::fake()->createWithContent(
            'shopify-services.md',
            "## Shopify Development\n\nWe build custom high-converting Shopify storefronts and migrations."
        );

        $response = $this->actingAs($admin, 'admin')
            ->post('/admin/knowledge', [
                'title' => 'Shopify Services Guide',
                'category' => 'services',
                'document' => $file,
            ]);

        $source = KnowledgeSource::firstOrFail();
        $response->assertRedirect(route('admin.knowledge.show', $source));

        $this->assertSame('pending_review', $source->status);
        $this->assertSame('clean', $source->security_flags['risk_level']);

        $knowledgeFile = $source->files()->firstOrFail();
        Storage::disk('knowledge')->assertExists($knowledgeFile->original_path);
        Storage::disk('knowledge')->assertExists($knowledgeFile->extracted_text_path);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.knowledge.approve', $source))
            ->assertRedirect(route('admin.knowledge.show', $source));

        $this->assertSame('approved', $source->fresh()->status);
    }

    public function test_duplicate_checksum_and_unsupported_executable_files_are_rejected(): void
    {
        $admin = Admin::factory()->create();
        Chatbot::factory()->defaultBot()->create();

        $content = 'Official customer support FAQ content.';
        $first = UploadedFile::fake()->createWithContent('faq.txt', $content);
        $duplicate = UploadedFile::fake()->createWithContent('faq-copy.txt', $content);

        $this->actingAs($admin, 'admin')->post('/admin/knowledge', [
            'title' => 'Customer FAQ',
            'category' => 'faq',
            'document' => $first,
        ])->assertRedirect();

        $this->actingAs($admin, 'admin')->post('/admin/knowledge', [
            'title' => 'Customer FAQ Duplicate',
            'category' => 'faq',
            'document' => $duplicate,
        ])->assertSessionHasErrors('document');

        $executable = UploadedFile::fake()->createWithContent('payload.php', '<?php system("id");');
        $this->actingAs($admin, 'admin')->post('/admin/knowledge', [
            'title' => 'Bad Script',
            'category' => 'support',
            'document' => $executable,
        ])->assertSessionHasErrors('document');
    }

    public function test_restricted_secret_fixture_is_blocked_from_approval(): void
    {
        $admin = Admin::factory()->create();
        Chatbot::factory()->defaultBot()->create();

        $secretFile = UploadedFile::fake()->createWithContent(
            'leaked-env.txt',
            "Internal config\nOPENAI_API_KEY=sk-proj-abcdefghijklmnopqrstuvwxyz123456\n"
        );

        $this->actingAs($admin, 'admin')->post('/admin/knowledge', [
            'title' => 'Leaked Config',
            'category' => 'policies',
            'document' => $secretFile,
        ])->assertRedirect();

        $source = KnowledgeSource::firstOrFail();
        $this->assertSame('blocked', $source->security_flags['risk_level']);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.knowledge.approve', $source))
            ->assertSessionHasErrors('approval');

        $this->assertSame('pending_review', $source->fresh()->status);
    }

    public function test_leadership_fixture_flags_for_manual_review_and_rejection_removes_store_assignments(): void
    {
        $admin = Admin::factory()->create(['role' => AdminRole::Admin]);
        $superAdmin = Admin::factory()->superAdmin()->create();
        $chatbot = Chatbot::factory()->defaultBot()->create();

        $hrFile = UploadedFile::fake()->createWithContent(
            'company-roster.txt',
            'The Chief Executive Officer and Board of Directors oversee the Employee Directory.'
        );

        $this->actingAs($admin, 'admin')->post('/admin/knowledge', [
            'title' => 'Company Roster',
            'category' => 'policies',
            'document' => $hrFile,
        ])->assertRedirect();

        $source = KnowledgeSource::firstOrFail();
        $this->assertSame('review_required', $source->security_flags['risk_level']);

        $assignment = KnowledgeStoreAssignment::create([
            'chatbot_id' => $chatbot->id,
            'knowledge_source_id' => $source->id,
            'vector_store_id' => 'vs_123',
            'status' => 'active',
        ]);

        $this->actingAs($admin, 'admin')
            ->post(route('admin.knowledge.reject', $source), [
                'rejection_reason' => 'Contains restricted leadership and employee directory references.',
            ])
            ->assertRedirect();

        $this->assertSame('rejected', $source->fresh()->status);
        $this->assertSame('removed', $assignment->fresh()->status);

        // Standard Admin cannot delete; Super Admin can delete
        $this->actingAs($admin, 'admin')
            ->delete(route('admin.knowledge.destroy', $source))
            ->assertForbidden();

        $this->actingAs($superAdmin, 'admin')
            ->delete(route('admin.knowledge.destroy', $source))
            ->assertRedirect(route('admin.knowledge'));

        $this->assertSoftDeleted($source);
    }
}
