<?php

namespace App\Providers;

use App\Proxy\Application\Checkers\HttpProxyChecker;
use App\Proxy\Application\Checkers\MtproxyChecker;
use App\Proxy\Application\Checkers\Socks4ProxyChecker;
use App\Proxy\Application\Checkers\Socks5ProxyChecker;
use App\Proxy\Application\CheckProxy;
use App\Proxy\Application\Ports\HttpClientInterface;
use App\Proxy\Application\Ports\TcpConnectorInterface;
use App\Proxy\Domain\ProxyRepositoryInterface;
use App\Proxy\Infrastructure\EloquentProxyRepository;
use App\Proxy\Infrastructure\LaravelHttpClient;
use App\Proxy\Infrastructure\StreamTcpConnector;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(ProxyRepositoryInterface::class, EloquentProxyRepository::class);
        $this->app->bind(HttpClientInterface::class, LaravelHttpClient::class);
        $this->app->bind(TcpConnectorInterface::class, StreamTcpConnector::class);

        foreach ([HttpProxyChecker::class, Socks4ProxyChecker::class, Socks5ProxyChecker::class] as $checker) {
            $this->app->bind(
                $checker,
                fn ($app) => new $checker(
                    $app->make(HttpClientInterface::class),
                    config('proxy.check_url'),
                ),
            );
        }

        $this->app->tag([
            HttpProxyChecker::class,
            MtproxyChecker::class,
            Socks4ProxyChecker::class,
            Socks5ProxyChecker::class,
        ], 'proxy.checkers');

        $this->app->bind(
            CheckProxy::class,
            fn ($app) => new CheckProxy(
                $app->make(ProxyRepositoryInterface::class),
                $app->tagged('proxy.checkers'),
            ),
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
