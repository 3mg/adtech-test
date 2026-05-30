<?php

namespace App\Proxy\Infrastructure;

use App\Proxy\Application\Ports\HttpClientInterface;
use App\Proxy\Application\Ports\HttpResponse;
use App\Proxy\Domain\Proxy;
use Illuminate\Support\Facades\Http;
use Throwable;

class LaravelHttpClient implements HttpClientInterface
{
    public function getThroughProxy(string $url, Proxy $proxy, string $scheme, float $timeout): HttpResponse
    {
        try {
            $response = Http::timeout($timeout)
                ->withOptions(['proxy' => $this->proxyUrl($proxy, $scheme)])
                ->get($url);

            return new HttpResponse($response->status());
        } catch (Throwable $exception) {
            return new HttpResponse($this->statusFromException($exception));
        }
    }

    private function proxyUrl(Proxy $proxy, string $scheme): string
    {
        $auth = '';

        if ($proxy->username) {
            $auth = rawurlencode($proxy->username);

            if ($proxy->password) {
                $auth .= ':'.rawurlencode($proxy->password);
            }

            $auth .= '@';
        }

        return "{$scheme}://{$auth}{$proxy->host}:{$proxy->port}";
    }

    private function statusFromException(Throwable $exception): int
    {
        if (preg_match('/\b(401|407)\b/', $exception->getMessage(), $matches) === 1) {
            return (int) $matches[1];
        }

        return 0;
    }
}
