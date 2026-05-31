<?php

namespace Database\Seeders;

use App\Models\Proxy;
use App\Models\User;
use App\Proxy\Domain\ProxyType;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    private const ADMIN_API_TOKEN = 'admin-api-token';

    private const API_USER_API_TOKEN = 'api-user-token';

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        User::query()->updateOrCreate(
            ['email' => 'admin@example.com'],
            [
                'name' => 'Admin',
                'password' => Hash::make('password'),
                'role' => 'ROLE_ADMIN',
                'api_token_hash' => User::hashApiToken(self::ADMIN_API_TOKEN),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'api_user@example.com'],
            [
                'name' => 'api_user',
                'password' => Hash::make('password'),
                'role' => 'ROLE_API',
                'api_token_hash' => User::hashApiToken(self::API_USER_API_TOKEN),
            ],
        );

        $proxies = [
            ['type' => ProxyType::Http, 'host' => 'proxy-ok-1', 'port' => 8888],
            ['type' => ProxyType::Http, 'host' => 'proxy-ok-2', 'port' => 8888],
            ['type' => ProxyType::Http, 'host' => 'proxy-http-auth', 'port' => 8888, 'username' => 'wrong', 'password' => 'wrong'],
            ['type' => ProxyType::Socks4, 'host' => 'proxy-socks4', 'port' => 1080],
            ['type' => ProxyType::Socks5, 'host' => 'proxy-socks5', 'port' => 1080],
            ['type' => ProxyType::Mtproxy, 'host' => 'proxy-mtproxy', 'port' => 443, 'config' => ['secret' => '0123456789abcdef0123456789abcdef']],
            ['type' => ProxyType::Http, 'host' => '127.0.0.1', 'port' => 8080],
            ['type' => ProxyType::Http, 'host' => '127.0.0.1', 'port' => 8081, 'username' => 'user', 'password' => 'pass'],
            ['type' => ProxyType::Socks4, 'host' => '127.0.0.1', 'port' => 1080],
            ['type' => ProxyType::Socks5, 'host' => '127.0.0.1', 'port' => 1081],
            ['type' => ProxyType::Mtproxy, 'host' => '127.0.0.1', 'port' => 443, 'config' => ['secret' => 'secret123']],
        ];

        $types = ProxyType::cases();

        for ($i = 1; $i <= 20; $i++) {
            $type = $types[($i - 1) % count($types)];
            $proxy = [
                'type' => $type,
                'host' => "10.10.{$i}.{$i}",
                'port' => 10_000 + $i,
            ];

            if ($i % 3 === 0) {
                $proxy['username'] = "proxy-user-{$i}";
                $proxy['password'] = "proxy-pass-{$i}";
            }

            if ($type === ProxyType::Mtproxy) {
                $proxy['config'] = ['secret' => "seed-secret-{$i}"];
            }

            $proxies[] = $proxy;
        }

        foreach ($proxies as $proxy) {
            Proxy::query()->firstOrCreate([
                'type' => $proxy['type'],
                'host' => $proxy['host'],
                'port' => $proxy['port'],
            ], array_diff_key($proxy, ['type' => true, 'host' => true, 'port' => true]));
        }
    }
}
