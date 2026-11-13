<?php

namespace Tests\Feature;

use Database\Seeders\SchoolProfileSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Header keamanan & larangan cache halaman privat (docs 06 §5, 08 C7). */
class SecurityHeadersTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_send_security_headers(): void
    {
        $this->seed(SchoolProfileSeeder::class);

        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
    }

    public function test_private_areas_are_never_cached(): void
    {
        foreach (['/admin/login', '/ortu/login', '/ortu/aktivasi/apa-saja'] as $url) {
            $cache = $this->get($url)->headers->get('Cache-Control');
            $this->assertStringContainsString('no-store', $cache, $url);
            $this->assertStringContainsString('private', $cache, $url);
        }
    }

    public function test_cloudflare_ip_list_is_valid(): void
    {
        $ranges = require base_path('bootstrap/cloudflare-ips.php');

        $this->assertNotEmpty($ranges);
        foreach ($ranges as $range) {
            [$ip, $bits] = explode('/', $range);
            $this->assertNotFalse(filter_var($ip, FILTER_VALIDATE_IP), $range);
            $this->assertTrue(is_numeric($bits), $range);
        }
    }
}
