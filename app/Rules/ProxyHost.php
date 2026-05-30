<?php

namespace App\Rules;

use App\Proxy\Domain\Proxy;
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

        if (! Proxy::isValidHost($value)) {
            $fail('The :attribute must be a valid IP address or hostname.');
        }
    }
}
