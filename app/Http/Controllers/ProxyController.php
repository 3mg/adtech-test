<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreProxyRequest;
use App\Http\Requests\UpdateProxyRequest;
use App\Models\Proxy;
use App\Proxy\Application\CheckProxy;
use App\Proxy\Domain\ProxyStatus;
use App\Proxy\Domain\ProxyType;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProxyController extends Controller
{
    public function index(Request $request): Response
    {
        $columns = ['id', 'type', 'host', 'port', 'status', 'checked_at'];

        if ($request->user()?->isAdmin()) {
            $columns[] = 'username';
            $columns[] = 'config';
        }

        return Inertia::render('proxies/Index', [
            'proxyTypes' => array_map(
                fn (ProxyType $type) => $type->value,
                ProxyType::cases()
            ),
            'proxies' => Proxy::query()
                ->orderByRaw('status = ? desc', [ProxyStatus::Unchecked->value])
                ->orderByRaw('status = ? desc', [ProxyStatus::Active->value])
                ->orderByDesc('checked_at')
                ->paginate(10, $columns),
        ]);
    }

    public function create(): RedirectResponse
    {
        return redirect()->route('proxies.index');
    }

    public function store(StoreProxyRequest $request): RedirectResponse
    {
        Proxy::create($request->validated());

        return redirect()->route('proxies.index');
    }

    public function update(UpdateProxyRequest $request, Proxy $proxy): RedirectResponse
    {
        $proxy->update($request->validated());

        return redirect()->route('proxies.index');
    }

    public function destroy(Proxy $proxy): RedirectResponse
    {
        $proxy->delete();

        return redirect()->route('proxies.index');
    }

    public function check(Request $request, Proxy $proxy, CheckProxy $checkProxy): RedirectResponse
    {
        $checkProxy->handle($proxy->id);

        return redirect()->route('proxies.index');
    }
}
