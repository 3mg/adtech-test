<?php

namespace App\Proxy\Application\Checkers;

use App\Proxy\Domain\Proxy;
use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;

class Socks4ProxyChecker extends HttpProxyChecker
{
    public function supports(Proxy $proxy): bool
    {
        return $proxy->type === ProxyType::Socks4;
    }

    public function check(Proxy $proxy, float $timeout): ProxyStatus
    {
        return $this->statusFromResponse(
            $this->http->getThroughProxy($this->checkUrl, $proxy, 'socks4', $timeout),
        );
    }
}
