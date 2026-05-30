<?php

namespace App\Jobs;

use App\Proxy\Application\CheckProxyRange;
use Illuminate\Bus\Batchable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class CheckProxyChunkJob implements ShouldQueue
{
    use Batchable, Queueable;

    public int $tries = 1;

    public int $timeout = 120;

    public function __construct(
        private readonly int $fromId,
        private readonly int $toId,
    ) {}

    public function handle(CheckProxyRange $checkProxyRange): void
    {
        if ($this->batch()?->cancelled()) {
            return;
        }

        $checkProxyRange->handle($this->fromId, $this->toId);
    }
}
