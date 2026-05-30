<?php

namespace App\Lock;

use Illuminate\Bus\Batch;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

class ProxyCheckLock
{
    private const KEY = 'proxies:check';

    private const TTL_SECONDS = 3600;

    public static function acquire(): Lock
    {
        return Cache::lock(self::KEY, self::TTL_SECONDS);
    }

    public static function release(?Batch $batch = null): void
    {
        Cache::lock(self::KEY, self::TTL_SECONDS)->forceRelease();
    }
}
