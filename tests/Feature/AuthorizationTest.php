<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_gets_401_on_policy_endpoints(): void
    {
        $policy = Policy::factory()->create();

        $this->getJson('/api/policies')->assertUnauthorized();
        $this->postJson('/api/policies', [])->assertUnauthorized();
        $this->getJson("/api/policies/{$policy->id}")->assertUnauthorized();
        $this->postJson("/api/policies/{$policy->id}/refresh")->assertUnauthorized();
    }

    public function test_agent_cannot_see_another_agents_policy_but_manager_can(): void
    {
        $owner = User::factory()->create(['role' => 'agent']);
        $otherAgent = User::factory()->create(['role' => 'agent']);
        $manager = User::factory()->create(['role' => 'manager']);
        $policy = Policy::factory()->for($owner, 'agent')->create();

        $this->actingAs($otherAgent)->getJson("/api/policies/{$policy->id}")->assertForbidden();
        $this->actingAs($manager)->getJson("/api/policies/{$policy->id}")->assertOk()
            ->assertJsonPath('data.id', $policy->id);
    }

    public function test_agent_cannot_see_the_report_but_manager_can(): void
    {
        $agent = User::factory()->create(['role' => 'agent']);
        $manager = User::factory()->create(['role' => 'manager']);

        $this->actingAs($agent)->getJson('/api/reports/agents')->assertForbidden();
        $this->actingAs($manager)->getJson('/api/reports/agents')->assertOk();
    }
}
