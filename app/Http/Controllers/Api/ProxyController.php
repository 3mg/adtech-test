<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreProxyRequest;
use App\Http\Requests\UpdateProxyRequest;
use App\Http\Resources\ProxyResource;
use App\Models\Proxy;
use App\Proxy\Application\CheckProxy;
use App\Proxy\Domain\ProxyStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class ProxyController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return ProxyResource::collection(
            Proxy::query()
                ->orderByRaw('status = ? desc', [ProxyStatus::Active->value])
                ->orderByDesc('checked_at')
                ->latest()
                ->paginate()
        );
    }

    public function store(StoreProxyRequest $request): ProxyResource
    {
        return ProxyResource::make(Proxy::create($request->validated()));
    }

    public function show(Proxy $proxy): ProxyResource
    {
        return ProxyResource::make($proxy);
    }

    public function update(UpdateProxyRequest $request, Proxy $proxy): ProxyResource
    {
        $proxy->update($request->validated());

        return ProxyResource::make($proxy);
    }

    public function destroy(Proxy $proxy): Response
    {
        $proxy->delete();

        return response()->noContent();
    }

    public function check(Proxy $proxy, CheckProxy $checkProxy): ProxyResource
    {
        $checkProxy->handle($proxy->id);

        return ProxyResource::make($proxy->refresh());
    }
}
