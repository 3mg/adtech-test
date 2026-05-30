<?php

namespace App\Proxy\Application\Checkers;

use App\Proxy\Application\Ports\HttpClientInterface;
use App\Proxy\Application\Ports\HttpResponse;
use App\Proxy\Domain\Proxy;
use App\Proxy\Domain\ProxyCheckerInterface;
use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;

class HttpProxyChecker implements ProxyCheckerInterface
{
    public function __construct(
        protected readonly HttpClientInterface $http,
        protected readonly string $checkUrl,
    ) {}

    public function supports(Proxy $proxy): bool
    {
        return $proxy->type === ProxyType::Http;
    }

    public function check(Proxy $proxy, float $timeout): ProxyStatus
    {
        return $this->statusFromResponse(
            $this->http->getThroughProxy($this->checkUrl, $proxy, 'http', $timeout),
        );
    }

    protected function statusFromResponse(HttpResponse $response): ProxyStatus
    {
        if (in_array($response->statusCode, [401, 407], true)) {
            return ProxyStatus::AuthFailed;
        }

        if ($response->successful()) {
            return ProxyStatus::Active;
        }

        return ProxyStatus::Dead;
    }
}
