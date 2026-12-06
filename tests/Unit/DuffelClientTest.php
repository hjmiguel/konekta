<?php

namespace Tests\Unit;

use Illuminate\Support\Facades\Http;
use Modules\Flight\Services\DuffelAuthenticationException;
use Modules\Flight\Services\DuffelBookingService;
use Modules\Flight\Services\DuffelClient;
use Modules\Flight\Services\DuffelPricing;
use RuntimeException;
use Tests\TestCase;

class DuffelClientTest extends TestCase
{
    public function test_test_request_uses_v2_headers_and_test_token(): void
    {
        config([
            'services.duffel.mode' => 'test',
            'services.duffel.access_token_test' => 'duffel_test_unit_test_token',
            'services.duffel.api_url' => 'https://api.duffel.com',
        ]);
        Http::fake(['api.duffel.com/*' => Http::response(['data' => []], 200)]);

        app(DuffelClient::class)->request('GET', '/air/offer_requests', ['limit' => 1]);

        Http::assertSent(function ($request) {
            return $request->hasHeader('Authorization', 'Bearer duffel_test_unit_test_token')
                && $request->hasHeader('Duffel-Version', 'v2')
                && str_contains($request->url(), '/air/offer_requests?limit=1');
        });
    }

    public function test_live_mode_is_refused_before_any_http_request(): void
    {
        config([
            'services.duffel.mode' => 'live',
            'services.duffel.access_token_test' => 'duffel_test_unit_test_token',
        ]);
        Http::fake();

        $this->expectException(RuntimeException::class);
        try {
            app(DuffelClient::class)->request('GET', '/air/offer_requests');
        } finally {
            Http::assertNothingSent();
        }
    }

    public function test_missing_token_is_reported_without_sending_a_request(): void
    {
        config([
            'services.duffel.mode' => 'test',
            'services.duffel.access_token_test' => null,
        ]);
        Http::fake();

        try {
            app(DuffelClient::class)->testConnection();
            $this->fail('A missing token must fail the connection test.');
        } catch (DuffelAuthenticationException $e) {
            $this->assertStringContainsString('DUFFEL_ACCESS_TOKEN_TEST', $e->diagnostic);
            Http::assertNothingSent();
        }
    }

    public function test_rejected_token_is_reported_without_retrying_or_exposing_credentials(): void
    {
        $token = 'duffel_test_unit_test_token';
        config([
            'services.duffel.mode' => 'test',
            'services.duffel.access_token_test' => $token,
        ]);
        Http::fake(['api.duffel.com/*' => Http::response(['detail' => $token], 401)]);

        try {
            app(DuffelClient::class)->testConnection();
            $this->fail('A rejected token must fail the connection test.');
        } catch (DuffelAuthenticationException $e) {
            $this->assertStringContainsString('HTTP 401', $e->diagnostic);
            $this->assertStringNotContainsString($token, $e->diagnostic);
            $this->assertStringNotContainsString('DUFFEL_ACCESS_TOKEN_TEST', $e->getMessage());
            Http::assertSentCount(1);
        }
    }

    public function test_saved_order_snapshot_does_not_contain_passenger_personal_data(): void
    {
        $service = new DuffelBookingService(new DuffelClient(), new DuffelPricing());
        $snapshot = $service->safeOrderSnapshot([
            'id' => 'ord_test',
            'booking_reference' => 'TESTPNR',
            'passengers' => [['given_name' => 'Test', 'family_name' => 'Passenger', 'email' => 'person@example.com']],
            'slices' => [['segments' => [['origin' => ['iata_code' => 'LAD'], 'passengers' => [['given_name' => 'Test']]]]]],
        ]);

        $this->assertSame('TESTPNR', $snapshot['booking_reference']);
        $this->assertArrayNotHasKey('passengers', $snapshot);
        $this->assertArrayNotHasKey('passengers', $snapshot['slices'][0]['segments'][0]);
    }
}
