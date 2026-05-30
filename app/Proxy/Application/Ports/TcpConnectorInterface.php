<?php

namespace App\Proxy\Application\Ports;

interface TcpConnectorInterface
{
    public function canConnect(string $host, int $port, float $timeout): bool;
}
