<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PriceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Pretend Yasmina answers, so no real call is made
        Http::fake([
            '*/oauth/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
            '*/prices*' => Http::response(
                json_decode(file_get_contents(base_path('tests/Fixtures/yasmina_prices.json')), true)
            ),
        ]);

        $this->actingAs(User::factory()->create());
    }

    public function test_two_price_requests_ask_for_only_one_token(): void
    {
        $this->getJson('/api/prices?property_cost=500000')->assertOk();
        $this->getJson('/api/prices?property_cost=500000')->assertOk();

        $tokenCalls = Http::recorded(fn (Request $request) => str_contains($request->url(), '/oauth/token'));

        $this->assertCount(1, $tokenCalls);
    }

    public function test_prices_are_sorted_cheapest_first(): void
    {
        $prices = $this->getJson('/api/prices?property_cost=500000')
            ->assertOk()
            ->json('data.*.price');

        $sorted = $prices;
        sort($sorted);

        $this->assertSame($sorted, $prices);
    }

    public function test_both_values_empty_returns_422_and_does_not_call_yasmina(): void
    {
        $this->getJson('/api/prices')
            ->assertStatus(422)
            ->assertJsonValidationErrors(['property_cost', 'contents_cost']);

        Http::assertNothingSent();
    }


public function test_unexpected_yasmina_error_returns_clean_502(): void
{
    // Throw away the fakes from setUp, then fake prices as a 400
    Http::swap(new \Illuminate\Http\Client\Factory);
    Http::fake([
        '*/oauth/token' => Http::response(['access_token' => 'fake-token', 'expires_in' => 3600]),
        '*/prices*' => Http::response(['raw' => 'secret yasmina text'], 400),
    ]);

    $this->getJson('/api/prices?property_cost=500000')
        ->assertStatus(502)
        ->assertExactJson(['message' => 'Yasmina returned an unexpected error. Please try again.']);
}
}
