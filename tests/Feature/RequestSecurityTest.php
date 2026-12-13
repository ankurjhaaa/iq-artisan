<?php

namespace Tymiqly\IqArtisan\Tests\Feature;

use Tymiqly\IqArtisan\Tests\TestCase;

class RequestSecurityTest extends TestCase
{
    public function test_cross_origin_and_missing_origin_post_requests_are_rejected(): void
    {
        $this->postJson('/iq-artisan/authenticate', [
            'password' => 'correct-horse-battery-staple-99',
        ], [
            'Origin' => 'https://evil.example.com',
        ])->assertStatus(403);

        $this->postJson('/iq-artisan/authenticate', [
            'password' => 'correct-horse-battery-staple-99',
        ])->assertStatus(403);
    }

    public function test_unsupported_content_type_is_rejected(): void
    {
        $this->post('/iq-artisan/authenticate', [
            'password' => 'correct-horse-battery-staple-99',
        ], [
            'Origin' => 'http://localhost',
            'Content-Type' => 'application/x-www-form-urlencoded',
        ])->assertStatus(415);
    }

    public function test_security_headers_are_present_and_no_permissive_cors(): void
    {
        $response = $this->get('/iq-artisan');

        $response->assertOk();
        $response->assertHeader('X-Content-Type-Options', 'nosniff');
        $response->assertHeader('X-Frame-Options', 'DENY');
        $response->assertHeader('Referrer-Policy', 'no-referrer');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
        $this->assertStringContainsString("default-src 'none'", (string) $response->headers->get('Content-Security-Policy'));
        $this->assertFalse($response->headers->has('Access-Control-Allow-Origin'));
    }

    public function test_ip_allowlist_restricts_access(): void
    {
        config()->set('iq-artisan.security.allowed_ips', ['203.0.113.10']);

        $this->get('/iq-artisan', ['REMOTE_ADDR' => '198.51.100.5'])->assertStatus(403);
        $this->get('/iq-artisan', ['REMOTE_ADDR' => '203.0.113.10'])->assertOk();
    }

    public function test_https_is_required_in_production_by_default(): void
    {
        $this->app['env'] = 'production';
        config()->set('iq-artisan.security.require_https_in_production', true);

        $this->get('http://localhost/iq-artisan')->assertStatus(403);
        $this->get('https://localhost/iq-artisan')->assertOk();
    }
}

