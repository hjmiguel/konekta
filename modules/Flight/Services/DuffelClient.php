<?php

namespace Modules\Flight\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class DuffelClient
{
    private const VERSION = 'v2';
    private const MAX_ATTEMPTS = 3;

    public function assertTestMode(): void
    {
        $token = (string) config('services.duffel.access_token_test');
        if (config('services.duffel.mode') !== 'test') {
            throw new DuffelAuthenticationException(__('Set DUFFEL_MODE=test in the server environment.'));
        }

        if (strpos($token, 'duffel_test_') !== 0 || $token === 'duffel_test_') {
            throw new DuffelAuthenticationException(__('Set DUFFEL_ACCESS_TOKEN_TEST to a valid Duffel test token in the server environment.'));
        }
    }

    public function request(string $method, string $path, array $query = [], ?array $payload = null, ?string $idempotencyKey = null): array
    {
        $this->assertTestMode();
        $token = (string) config('services.duffel.access_token_test');
        $url = rtrim(config('services.duffel.api_url', 'https://api.duffel.com'), '/') . '/' . ltrim($path, '/');

        for ($attempt = 1; $attempt <= self::MAX_ATTEMPTS; $attempt++) {
            try {
                $headers = ['Duffel-Version' => self::VERSION, 'Accept' => 'application/json'];
                if ($idempotencyKey) $headers['Idempotency-Key'] = $idempotencyKey;
                $pending = Http::withToken($token)
                    ->withHeaders($headers)
                    ->timeout(35)
                    ->connectTimeout(8);
                $options = ['query' => $query];
                if ($payload !== null) $options['json'] = $payload;
                $response = $pending->send(strtoupper($method), $url, $options);
            } catch (\Illuminate\Http\Client\ConnectionException $e) {
                if ($attempt < self::MAX_ATTEMPTS) {
                    usleep($attempt * 200000);
                    continue;
                }
                Log::warning('Duffel API connection failed', ['method' => strtoupper($method), 'path' => $path]);
                throw new RuntimeException(__('Flight search is temporarily unavailable. Please try again.'));
            }

            if ($response->status() === 429 || $response->serverError()) {
                if ($attempt < self::MAX_ATTEMPTS) {
                    $retryAfter = min(2, max(0, (int) $response->header('Retry-After', $attempt)));
                    usleep(max($retryAfter, $attempt) * 250000);
                    continue;
                }
            }

            if (!$response->successful()) {
                Log::warning('Duffel API request rejected', [
                    'method' => strtoupper($method),
                    'path' => $path,
                    'status' => $response->status(),
                ]);
                if ($response->status() === 401) {
                    throw new DuffelAuthenticationException(__('Duffel rejected the test token (HTTP 401). Update DUFFEL_ACCESS_TOKEN_TEST on the server and refresh the Laravel configuration cache.'));
                }
                if ($response->status() === 403) {
                    throw new DuffelAuthenticationException(__('Duffel denied access (HTTP 403). Check the permissions of the Duffel test token.'));
                }
                throw new RuntimeException(__('Duffel could not complete this request. Please try again.'));
            }

            return $response->json() ?: [];
        }

        throw new RuntimeException(__('Duffel could not complete this request. Please try again.'));
    }

    public function testConnection(): bool
    {
        $this->request('POST', '/air/offer_requests', ['return_offers' => 'true'], ['data' => [
            'slices' => [[
                'origin' => 'LAD',
                'destination' => 'LIS',
                'departure_date' => now()->addDays(30)->toDateString(),
            ]],
            'passengers' => [['type' => 'adult']],
            'cabin_class' => 'economy',
        ]], 'duffel-connection-test-' . now()->format('Ymd'));
        return true;
    }
}
