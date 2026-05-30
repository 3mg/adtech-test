<?php

namespace App\Proxy\Application;

use App\Proxy\Domain\Proxy;
use App\Proxy\Domain\ProxyCheckerInterface;
use App\Proxy\Domain\ProxyRepositoryInterface;
use App\Proxy\Domain\ProxyStatus;

class CheckProxy
{
    /** @var list<ProxyCheckerInterface> */
    private array $checkers;

    /**
     * @param  iterable<ProxyCheckerInterface>  $checkers
     */
    public function __construct(
        private readonly ProxyRepositoryInterface $proxies,
        iterable $checkers,
    ) {
        $this->checkers = is_array($checkers) ? array_values($checkers) : iterator_to_array($checkers, false);
    }

    public function handle(int $proxyId): ProxyStatus
    {
        return $this->handleProxy($this->proxies->get($proxyId));
    }

    public function handleProxy(Proxy $proxy): ProxyStatus
    {
        $status = $this->check($proxy);

        $this->proxies->markChecked($proxy->id, $status);

        return $status;
    }

    private function check(Proxy $proxy): ProxyStatus
    {
        foreach ($this->checkers as $checker) {
            if ($checker->supports($proxy)) {
                return $checker->check($proxy, 3.0);
            }
        }

        return ProxyStatus::Dead;
    }
}
