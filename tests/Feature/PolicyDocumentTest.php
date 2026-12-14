<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PolicyDocumentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
    }

    public function test_owner_can_upload_a_document_and_it_is_stored_privately(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $policy = Policy::factory()->for($agent, 'agent')->create();

        $response = $this->actingAs($agent)
            ->postJson("/api/policies/{$policy->id}/documents", [
                'document' => UploadedFile::fake()->create('national-id.pdf', 200, 'application/pdf'),
            ])
            ->assertCreated()
            ->assertJsonPath('data.name', 'national-id.pdf')
            ->assertJsonMissingPath('data.path');

        $document = $policy->documents()->first();
        $this->assertNotNull($document);
        $this->assertSame($agent->id, $document->uploaded_by);
        $this->assertNotSame('national-id.pdf', basename($document->path)); // random name
        Storage::disk('local')->assertExists($document->path);
        $this->assertSame($document->id, $response->json('data.id'));
    }

    public function test_other_agent_cannot_upload_but_manager_can(): void
    {
        $owner = User::factory()->create(['role' => 'agent']);
        $otherAgent = User::factory()->create(['role' => 'agent']);
        $manager = User::factory()->create(['role' => 'manager']);
        $policy = Policy::factory()->for($owner, 'agent')->create();

        $this->actingAs($otherAgent)
            ->postJson("/api/policies/{$policy->id}/documents", [
                'document' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
            ])
            ->assertForbidden();
        $this->assertDatabaseCount('policy_documents', 0);

        $this->actingAs($manager)
            ->postJson("/api/policies/{$policy->id}/documents", [
                'document' => UploadedFile::fake()->create('id.png', 100, 'image/png'),
            ])
            ->assertCreated();
    }

    public function test_wrong_type_or_too_big_file_is_rejected(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $policy = Policy::factory()->for($agent, 'agent')->create();

        $this->actingAs($agent)
            ->postJson("/api/policies/{$policy->id}/documents", [
                'document' => UploadedFile::fake()->create('script.exe', 10, 'application/x-msdownload'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');

        $this->actingAs($agent)
            ->postJson("/api/policies/{$policy->id}/documents", [
                'document' => UploadedFile::fake()->create('big.pdf', 6000, 'application/pdf'),
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');

        $this->actingAs($agent)
            ->postJson("/api/policies/{$policy->id}/documents", [])
            ->assertStatus(422)
            ->assertJsonValidationErrors('document');

        $this->assertDatabaseCount('policy_documents', 0);
    }

    public function test_download_is_only_for_the_owner_or_a_manager(): void
    {
        $owner = User::factory()->create(['role' => 'agent']);
        $otherAgent = User::factory()->create(['role' => 'agent']);
        $policy = Policy::factory()->for($owner, 'agent')->create();

        $this->actingAs($owner)->postJson("/api/policies/{$policy->id}/documents", [
            'document' => UploadedFile::fake()->create('id.pdf', 100, 'application/pdf'),
        ])->assertCreated();
        $document = $policy->documents()->first();
        $url = "/api/policies/{$policy->id}/documents/{$document->id}";

        $this->actingAs($owner)->get($url)->assertOk()->assertDownload('id.pdf');
        $this->actingAs($otherAgent)->getJson($url)->assertForbidden();
        $this->actingAs($owner)->getJson("/api/policies/{$policy->id}/documents")
            ->assertOk()
            ->assertJsonCount(1, 'data');
    }

    public function test_a_document_cannot_be_read_through_another_policy(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $myPolicy = Policy::factory()->for($agent, 'agent')->create();
        $otherPolicy = Policy::factory()->create();

        $this->actingAs(User::factory()->create(['role' => 'manager']))
            ->postJson("/api/policies/{$otherPolicy->id}/documents", [
                'document' => UploadedFile::fake()->create('secret.pdf', 100, 'application/pdf'),
            ])->assertCreated();
        $secret = $otherPolicy->documents()->first();

        // The document belongs to another policy, so the URL with my policy must not find it.
        $this->actingAs($agent)
            ->getJson("/api/policies/{$myPolicy->id}/documents/{$secret->id}")
            ->assertNotFound();
    }

    public function test_guest_gets_401(): void
    {
        $policy = Policy::factory()->create();

        $this->getJson("/api/policies/{$policy->id}/documents")->assertUnauthorized();
        $this->postJson("/api/policies/{$policy->id}/documents", [])->assertUnauthorized();
    }
}
