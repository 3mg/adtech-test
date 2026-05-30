<?php

namespace Tests\Unit\Rules;

use App\Proxy\Domain\Proxy;
use App\Rules\ProxyHost;
use Illuminate\Support\Facades\Validator;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ProxyHostTest extends TestCase
{
    #[DataProvider('validHosts')]
    public function test_proxy_domain_accepts_valid_ip_addresses_and_hostnames(string $host): void
    {
        $this->assertTrue(Proxy::isValidHost($host));
    }

    #[DataProvider('invalidHosts')]
    public function test_proxy_domain_rejects_invalid_hosts(string $host): void
    {
        $this->assertFalse(Proxy::isValidHost($host));
    }

    #[DataProvider('validHosts')]
    public function test_it_accepts_valid_ip_addresses_and_domain_names(string $host): void
    {
        $validator = Validator::make(['host' => $host], [
            'host' => [new ProxyHost],
        ]);

        $this->assertFalse($validator->fails());
    }

    #[DataProvider('invalidHosts')]
    public function test_it_rejects_invalid_hosts(string $host): void
    {
        $validator = Validator::make(['host' => $host], [
            'host' => [new ProxyHost],
        ]);

        $this->assertTrue($validator->fails());
    }

    public static function validHosts(): array
    {
        return [
            ['127.0.0.1'],
            ['::1'],
            ['2001:db8::1'],
            ['localhost'],
            ['example'],
            ['proxy-1'],
            ['example.com'],
            ['proxy-01.example.co.uk'],
            ['xn--d1acufc.xn--p1ai'],
            ['example.com.'],
        ];
    }

    public static function invalidHosts(): array
    {
        return [
            ['http://example.com'],
            ['example..com'],
            ['-example.com'],
            ['example-.com'],
            ['-proxy-1'],
            ['proxy-1-'],
            ['bad_domain.com'],
            ['256.256.256.256'],
            ['[::1]'],
            [str_repeat('a', 64).'.com'],
        ];
    }
}
