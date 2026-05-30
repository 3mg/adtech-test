<?php

namespace App\Proxy\Application\Ports;

use App\Proxy\Domain\Proxy;

interface HttpClientInterface
{
    public function getThroughProxy(string $url, Proxy $proxy, string $scheme, float $timeout): HttpResponse;
}
