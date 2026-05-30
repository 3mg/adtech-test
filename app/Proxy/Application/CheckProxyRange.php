<?php

namespace App\Proxy\Application;

use App\Proxy\Domain\ProxyRepositoryInterface;

class CheckProxyRange
{
    public function __construct(
        private readonly ProxyRepositoryInterface $proxies,
        private readonly CheckProxy $checkProxy,
    ) {}

    public function handle(int $fromId, int $toId): void
    {
        foreach ($this->proxies->lazyByIdRange($fromId, $toId) as $proxy) {
            $this->checkProxy->handleProxy($proxy);
        }
    }
}
