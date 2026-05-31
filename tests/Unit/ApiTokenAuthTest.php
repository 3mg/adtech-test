<?php

namespace Tests\Unit;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenAuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_api_requires_bearer_token(): void
    {
        $this->getJson('/api/proxies')->assertUnauthorized();
    }

    public function test_api_accepts_valid_token(): void
    {
        User::factory()->create([
            'api_token_hash' => User::hashApiToken('api-user-token'),
        ]);

        $this->withToken('api-user-token')
            ->getJson('/api/proxies')
            ->assertOk();
    }

    public function test_admin_token_can_create_proxy(): void
    {
        User::factory()->create([
            'role' => 'ROLE_ADMIN',
            'api_token_hash' => User::hashApiToken('admin-api-token'),
        ]);

        $this->withToken('admin-api-token')
            ->postJson('/api/proxies', [
                'type' => 'http',
                'host' => 'proxy-api-test',
                'port' => 8888,
            ])
            ->assertCreated();
    }
}
