<?php

namespace Tests\Feature;

use App\Models\Policy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IssuePolicyTest extends TestCase
{
    use RefreshDatabase;

    private function fakeYasmina($policyResponse): void
    {
        Http::fake([
            '*/oauth/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
            '*/policies' => $policyResponse,
        ]);
    }

    private function validPayload(): array
    {
        return [
            'insurance_provider' => 'walaa',
            'property_cost' => 500000,
            'personal_details' => [
                'name' => 'Test Customer', 'name_ar' => 'عميل تجربة', 'email' => 'test@example.com',
                'phone_number' => '+966501234567', 'birthdate' => '1990-01-01',
                'nationality' => 'SA', 'nationality_id' => '1012345678', 'gender' => 'M',
            ],
            'building_details' => ['building_age' => 5, 'building_type' => 'villa', 'apartment_size' => 300],
            'address' => [
                'street_name' => 'Ahmad Al Gazali', 'building_number' => '7866', 'district_name' => 'Al Arid Dist.',
                'city_name' => 'Riyadh', 'additional_number' => '2641', 'zip_code' => '13342', 'unit_number' => '1',
            ],
            'iban' => 'SA0380000000608010167519',
            'start_date' => now()->addDays(2)->format('Y-m-d'),
            'has_agreed_to_terms_and_conditions' => true,
        ];
    }

    public function test_issuing_a_policy_saves_a_row_with_yasmina_id_price_and_payment_link(): void
    {
        $this->fakeYasmina(Http::response(
            json_decode(file_get_contents(base_path('tests/Fixtures/yasmina_policy.json')), true), 201
        ));
        $agent = User::factory()->create();

        $this->actingAs($agent)
            ->postJson('/api/policies', $this->validPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'awaiting_payment');

        $this->assertDatabaseHas('policies', [
            'user_id' => $agent->id,
            'yasmina_id' => 4065,
            'price' => 603.75,
            'payment_url' => 'https://staging.yasmina.ai/short/NK6EV',
        ]);
    }

    public function test_yasmina_422_comes_back_as_422_with_the_same_field_messages(): void
    {
        $this->fakeYasmina(Http::response([
            'code' => '42201',
            'message' => 'The given data was invalid.',
            'details' => ['iban' => ['The iban is invalid.']],
        ], 422));

        $this->actingAs(User::factory()->create())
            ->postJson('/api/policies', $this->validPayload())
            ->assertStatus(422)
            ->assertJsonPath('errors.iban.0', 'The iban is invalid.');

        $this->assertDatabaseCount('policies', 0);
    }

    public function test_yasmina_500_returns_our_own_error_shape(): void
    {
        $this->fakeYasmina(Http::response('Server Error', 500));

        $this->actingAs(User::factory()->create())
            ->postJson('/api/policies', $this->validPayload())
            ->assertStatus(503)
            ->assertExactJson(['message' => 'The insurance service is unavailable right now. Please try again.']);

        $this->assertDatabaseCount('policies', 0);
    }

    public function test_refresh_reads_the_status_from_yasmina_and_saves_it(): void
    {
        Http::fake([
            '*/oauth/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
            '*/policies/4065' => Http::response(['data' => [
                'id' => 4065,
                'status' => 1,
                'price' => 603.75,
                'policy_url' => 'https://staging.yasmina.ai/policy.pdf',
                'invoice_url' => 'https://staging.yasmina.ai/invoice.pdf',
            ]]),
        ]);
        $agent = User::factory()->create(['role' => 'agent']);
        $policy = Policy::factory()->for($agent, 'agent')->create(['yasmina_id' => 4065]);

        $this->actingAs($agent)
            ->postJson("/api/policies/{$policy->id}/refresh")
            ->assertOk()
            ->assertJsonPath('data.status', 'paid')
            ->assertJsonPath('data.policy_document_url', 'https://staging.yasmina.ai/policy.pdf');
    }
}
