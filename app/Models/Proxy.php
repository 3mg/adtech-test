<?php

namespace App\Models;

use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['type', 'host', 'port', 'username', 'password', 'config'])]
class Proxy extends Model
{
    protected $table = 'proxies';

    protected $attributes = [
        'type' => 'http',
        'status' => 'unchecked',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProxyType::class,
            'status' => ProxyStatus::class,
            'password' => 'encrypted',
            'config' => 'encrypted:array',
            'checked_at' => 'datetime',
        ];
    }
}
