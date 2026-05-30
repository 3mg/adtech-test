<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ProxyHost implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute must be a valid IP address or hostname.');

            return;
        }

        $host = trim($value);

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return;
        }

        if (preg_match('/^\d+\.\d+\.\d+\.\d+$/', $host) === 1) {
            $fail('The :attribute must be a valid IP address or hostname.');

            return;
        }

        $domain = rtrim($host, '.');

        if ($domain === '' || strlen($domain) > 253) {
            $fail('The :attribute must be a valid IP address or hostname.');

            return;
        }

        foreach (explode('.', $domain) as $label) {
            if ($label === '' || strlen($label) > 63) {
                $fail('The :attribute must be a valid IP address or hostname.');

                return;
            }
        }

        if (filter_var($domain, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME) === false) {
            $fail('The :attribute must be a valid IP address or hostname.');
        }
    }
}
