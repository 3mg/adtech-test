<?php

namespace App\Proxy\Application\Checkers;

use App\Proxy\Application\Ports\TcpConnectorInterface;
use App\Proxy\Domain\Proxy;
use App\Proxy\Domain\ProxyCheckerInterface;
use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;

class MtproxyChecker implements ProxyCheckerInterface
{
    public function __construct(private readonly TcpConnectorInterface $tcp) {}

    public function supports(Proxy $proxy): bool
    {
        return $proxy->type === ProxyType::Mtproxy;
    }

    public function check(Proxy $proxy, float $timeout): ProxyStatus
    {
        return $this->tcp->canConnect($proxy->host, $proxy->port, $timeout)
            ? ProxyStatus::Active
            : ProxyStatus::Dead;
    }
}
