<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ProxyResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $isAdmin = $request->user()?->isAdmin() ?? false;

        return [
            'id' => $this->id,
            'type' => $this->type->value,
            'host' => $this->host,
            'port' => $this->port,
            'username' => $this->when($isAdmin, $this->username),
            'config' => $this->when($isAdmin, $this->config),
            'status' => $this->status->value,
            'checked_at' => $this->checked_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}
