<?php

namespace Tests\Unit;

use App\Models\Proxy as ProxyModel;
use App\Proxy\Application\Checkers\HttpProxyChecker;
use App\Proxy\Application\Checkers\MtproxyChecker;
use App\Proxy\Application\CheckProxy;
use App\Proxy\Application\Ports\HttpClientInterface;
use App\Proxy\Application\Ports\HttpResponse;
use App\Proxy\Application\Ports\TcpConnectorInterface;
use App\Proxy\Domain\Proxy as DomainProxy;
use App\Proxy\Domain\ProxyCheckerInterface;
use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;
use App\Proxy\Infrastructure\EloquentProxyRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ProxyCheckerTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_marks_proxy_as_active(): void
    {
        $proxy = ProxyModel::create(['host' => '127.0.0.1', 'port' => 8080]);
        $checker = new CheckProxy(new EloquentProxyRepository, [
            new class implements ProxyCheckerInterface
            {
                public function supports(DomainProxy $proxy): bool
                {
                    return true;
                }

                public function check(DomainProxy $proxy, float $timeout): ProxyStatus
                {
                    return ProxyStatus::Active;
                }
            },
        ]);

        $checker->handle($proxy->id);

        $this->assertSame(ProxyStatus::Active, $proxy->refresh()->status);
        $this->assertNotNull($proxy->checked_at);
    }

    public function test_it_marks_proxy_as_dead(): void
    {
        $proxy = ProxyModel::create(['host' => '127.0.0.1', 'port' => 8080]);
        $checker = new CheckProxy(new EloquentProxyRepository, [
            new class implements ProxyCheckerInterface
            {
                public function supports(DomainProxy $proxy): bool
                {
                    return true;
                }

                public function check(DomainProxy $proxy, float $timeout): ProxyStatus
                {
                    return ProxyStatus::Dead;
                }
            },
        ]);

        $checker->handle($proxy->id);

        $this->assertSame(ProxyStatus::Dead, $proxy->refresh()->status);
        $this->assertNotNull($proxy->checked_at);
    }

    public function test_it_marks_proxy_auth_failed(): void
    {
        $proxy = ProxyModel::create(['host' => '127.0.0.1', 'port' => 8080]);
        $checker = new CheckProxy(new EloquentProxyRepository, [
            new class implements ProxyCheckerInterface
            {
                public function supports(DomainProxy $proxy): bool
                {
                    return true;
                }

                public function check(DomainProxy $proxy, float $timeout): ProxyStatus
                {
                    return ProxyStatus::AuthFailed;
                }
            },
        ]);

        $checker->handle($proxy->id);

        $this->assertSame(ProxyStatus::AuthFailed, $proxy->refresh()->status);
        $this->assertNotNull($proxy->checked_at);
    }

    public function test_it_encrypts_password_and_casts_type(): void
    {
        $proxy = ProxyModel::create([
            'type' => ProxyType::Socks5,
            'host' => '127.0.0.1',
            'port' => 1080,
            'password' => 'secret',
        ]);

        $rawPassword = DB::table('proxies')->where('id', $proxy->id)->value('password');
        $loaded = ProxyModel::findOrFail($proxy->id);

        $this->assertNotSame('secret', $rawPassword);
        $this->assertSame('secret', $loaded->password);
        $this->assertSame(ProxyType::Socks5, $loaded->type);

        $loaded->forceFill(['status' => ProxyStatus::Active])->save();

        $this->assertSame(ProxyStatus::Active, $loaded->refresh()->status);
    }

    public function test_http_checker_uses_http_port(): void
    {
        $checker = new HttpProxyChecker(
            new class implements HttpClientInterface
            {
                public function getThroughProxy(string $url, DomainProxy $proxy, string $scheme, float $timeout): HttpResponse
                {
                    return new HttpResponse(500);
                }
            },
            'https://www.google.com/',
        );

        $proxy = new DomainProxy(1, ProxyType::Http, 'proxy', 8888);

        $this->assertSame(ProxyStatus::Dead, $checker->check($proxy, 3));
    }

    public function test_mtproxy_checker_uses_tcp_port(): void
    {
        $checker = new MtproxyChecker(new class implements TcpConnectorInterface
        {
            public function canConnect(string $host, int $port, float $timeout): bool
            {
                return true;
            }
        });

        $proxy = new DomainProxy(1, ProxyType::Mtproxy, 'proxy', 443);

        $this->assertSame(ProxyStatus::Active, $checker->check($proxy, 3));
    }
}
