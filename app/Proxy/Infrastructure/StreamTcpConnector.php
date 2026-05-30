<?php

namespace App\Proxy\Infrastructure;

use App\Proxy\Application\Ports\TcpConnectorInterface;

class StreamTcpConnector implements TcpConnectorInterface
{
    public function canConnect(string $host, int $port, float $timeout): bool
    {
        $socket = @fsockopen($host, $port, $errno, $error, $timeout);

        if (! $socket) {
            return false;
        }

        fclose($socket);

        return true;
    }
}
