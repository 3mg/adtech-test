<?php

namespace App\Proxy\Application\Ports;

final readonly class HttpResponse
{
    public function __construct(public int $statusCode) {}

    public function successful(): bool
    {
        return $this->statusCode >= 200 && $this->statusCode < 300;
    }
}
