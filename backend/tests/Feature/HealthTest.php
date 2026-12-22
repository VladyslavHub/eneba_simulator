<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_health_reports_database_and_search_ready(): void
    {
        $this->getJson('/api/health')
            ->assertOk()
            ->assertExactJson(['status' => 'ok', 'search' => 'ok']);
    }

    public function test_user_endpoint_requires_sign_in(): void
    {
        $this->getJson('/api/user')->assertUnauthorized();
    }

    public function test_user_endpoint_returns_401_without_a_json_accept_header(): void
    {
        $this->get('/api/user')->assertUnauthorized();
    }
}
