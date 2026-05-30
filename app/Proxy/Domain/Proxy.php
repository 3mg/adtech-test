<?php

namespace App\Proxy\Domain;

final readonly class Proxy
{
    public function __construct(
        public int $id,
        public ProxyType $type,
        public string $host,
        public int $port,
        public ?string $username = null,
        public ?string $password = null,
        public array $config = [],
    ) {}

    public static function isValidHost(string $host): bool
    {
        $host = trim($host);

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return true;
        }

        if (preg_match('/^\d+\.\d+\.\d+\.\d+$/', $host) === 1) {
            return false;
        }

        $hostname = rtrim($host, '.');

        if ($hostname === '' || strlen($hostname) > 253) {
            return false;
        }

        foreach (explode('.', $hostname) as $label) {
            if ($label === '' || strlen($label) > 63) {
                return false;
            }
        }

        return filter_var($hostname, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) !== false;
    }
}
