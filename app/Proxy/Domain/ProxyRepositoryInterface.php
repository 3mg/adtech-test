<?php

namespace App\Proxy\Domain;

interface ProxyRepositoryInterface
{
    public function get(int $id): Proxy;

    /**
     * @return iterable<Proxy>
     */
    public function lazyByIdRange(int $fromId, int $toId): iterable;

    public function markChecked(int $id, ProxyStatus $status): void;
}
