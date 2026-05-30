<?php

namespace App\Proxy\Infrastructure;

use App\Models\Proxy as ProxyModel;
use App\Proxy\Domain\Proxy as DomainProxy;
use App\Proxy\Domain\ProxyRepositoryInterface;
use App\Proxy\Domain\ProxyStatus;
use Illuminate\Contracts\Encryption\DecryptException;

class EloquentProxyRepository implements ProxyRepositoryInterface
{
    public function get(int $id): DomainProxy
    {
        return $this->toDomain(ProxyModel::query()->findOrFail($id));
    }

    public function lazyByIdRange(int $fromId, int $toId): iterable
    {
        return ProxyModel::query()
            ->whereBetween('id', [$fromId, $toId])
            ->lazyById()
            ->map(fn (ProxyModel $proxy) => $this->toDomain($proxy));
    }

    public function markChecked(int $id, ProxyStatus $status): void
    {
        ProxyModel::query()
            ->whereKey($id)
            ->update([
                'status' => $status->value,
                'checked_at' => now(),
            ]);
    }

    private function toDomain(ProxyModel $proxy): DomainProxy
    {
        return new DomainProxy(
            id: $proxy->id,
            type: $proxy->type,
            host: $proxy->host,
            port: $proxy->port,
            username: $proxy->username,
            password: $this->safePassword($proxy),
            config: $this->safeConfig($proxy),
        );
    }

    private function safePassword(ProxyModel $proxy): ?string
    {
        try {
            return $proxy->password;
        } catch (DecryptException) {
            return null;
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function safeConfig(ProxyModel $proxy): array
    {
        try {
            return $proxy->config ?? [];
        } catch (DecryptException) {
            return [];
        }
    }
}
