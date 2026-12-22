<?php

namespace Tests\Feature;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class TrustedProxyTest extends TestCase
{
    public function test_proxy_headers_set_https_without_letting_clients_fake_their_ip(): void
    {
        Route::get('/proxy-check', fn (Request $request) => [
            'secure' => $request->isSecure(),
            'ip' => $request->ip(),
            'host' => $request->getHost(),
        ]);

        $this->getJson('/proxy-check', [
            'X-Forwarded-Proto' => 'https',
            'X-Forwarded-For' => '1.2.3.4, 203.0.113.7',
            'X-Forwarded-Host' => 'attacker.example',
        ])->assertExactJson(['secure' => true, 'ip' => '203.0.113.7', 'host' => 'localhost']);
    }
}
