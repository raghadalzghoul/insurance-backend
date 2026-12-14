<?php

namespace App\Services;

use App\Exceptions\YasminaException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class YasminaService             // one class that does every yasmina call..only place in my app that talks to Yasmina
{
    private const TOKEN_CACHE_KEY = 'yasmina_access_token';

    public function token(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);        //if we already have a token, return it. No Yasmina call
        if ($cached) {
            return $cached;
        }

        $response = Http::baseUrl(config('services.yasmina.base_url'))
            ->timeout(config('services.yasmina.timeout'))
            ->acceptJson()
            ->post('/oauth/token', [
                'grant_type' => 'client_credentials',
                'client_id' => config('services.yasmina.client_id'),
                'client_secret' => config('services.yasmina.client_secret'),
            ]);
        if ($response->failed()) {
            throw YasminaException::unavailable();
        }

        $token = $response->json('access_token');
        $expiresIn = (int) $response->json('expires_in', 3600);

        //  60 seconds less than Yasmina says, so never send an expired token
        Cache::put(self::TOKEN_CACHE_KEY, $token, max($expiresIn - 60, 60));

        return $token;
    }

    public function forgetToken(): void
    {
        Cache::forget(self::TOKEN_CACHE_KEY);
    }

    private function request(string $method, string $path, array $data = []): Response
    {
        $response = $this->send($method, $path, $data);

        // Token expired or revoked: get a fresh one and retry ONCE
        if ($response->status() === 401) {
            $this->forgetToken();
            $response = $this->send($method, $path, $data);
        }

        if ($response->serverError()) {
            throw YasminaException::unavailable();
        }

        return $response;
    }

    private function send(string $method, string $path, array $data): Response
    {
        try {
            return Http::baseUrl(config('services.yasmina.base_url'))
                ->timeout(config('services.yasmina.timeout'))
                ->acceptJson()
                ->withToken($this->token())
                ->{$method}($path, $data);
        } catch (ConnectionException $e) {
            throw YasminaException::unavailable();
        }
    }

    public function getPrices(?float $propertyCost, ?float $contentsCost): array
    {
        $query = array_filter([                             //array_filter(...) removes the empty one, so we don't send contents_cost= with no value.
            'property_cost' => $propertyCost,
            'contents_cost' => $contentsCost,
        ], fn ($value) => $value !== null);              

        return $this->request('get', '/api/v1/property/prices', $query)
            ->throw()
            ->json();                                     //turns the answer into a PHP array.
    }

    public function lookupAddress(string $shortAddress): ?array
    {
        $response = $this->request('get', '/api/v1/property/address-from-short', [
            'short_address' => $shortAddress,
        ]);

        if (in_array($response->status(), [400, 404])) {
            return null; // invalid or not found
        }

        return $response->throw()->json();
    }

    public function issuePolicy(array $data): array
    {
        $response = $this->request('post', '/api/v1/property/policies', $data);

        if ($response->status() === 422) {
            throw ValidationException::withMessages(
                $response->json('details', ['general' => [$response->json('message', 'Invalid data.')]])
            );
        }

        return $response->throw()->json();
    }

    public function getPolicy(int $yasminaId): array
    {
        $json = $this->request('get', "/api/v1/property/policies/{$yasminaId}")
            ->throw()
            ->json();

        // Show policy comes back wrapped: { "data": { ...policy... } }. Take the policy out.
        $policy = $json['data'] ?? $json;

        // Still no status? Yasmina sent something we don't understand.
        if (! is_array($policy) || ! array_key_exists('status', $policy)) {
            // Write only the key names to the log (no customer data), so we can see the real shape.
            Log::warning('Unexpected Yasmina show-policy response', [
                'yasmina_id' => $yasminaId,
                'keys' => is_array($json) ? array_keys($json) : gettype($json),
            ]);

            throw YasminaException::unavailable();
        }

        return $policy;
    }
}
