<?php

namespace App\Proxy\Domain;

interface ProxyCheckerInterface
{
    public function supports(Proxy $proxy): bool;

    public function check(Proxy $proxy, float $timeout): ProxyStatus;
}
