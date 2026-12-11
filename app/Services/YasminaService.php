<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class YasminaService             // one class that does every yasmina call
{
    private const TOKEN_CACHE_KEY = 'yasmina_access_token';

    public function token(): string
    {
        $cached = Cache::get(self::TOKEN_CACHE_KEY);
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
            ])
            ->throw();

        $token = $response->json('access_token');
        $expiresIn = (int) $response->json('expires_in', 3600);

        // Keep it 60 seconds less than Yasmina says, so we never send an expired token
        Cache::put(self::TOKEN_CACHE_KEY, $token, max($expiresIn - 60, 60));

        return $token;
    }

    public function forgetToken(): void
    {
        Cache::forget(self::TOKEN_CACHE_KEY);
    }
}
