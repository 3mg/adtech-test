<?php

namespace App\Http\Requests;

use App\Proxy\Domain\ProxyType;
use App\Rules\ProxyHost;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateProxyRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->merge([
            'username' => $this->filled('username') ? $this->input('username') : '',
        ]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'type' => ['required', new Enum(ProxyType::class)],
            'host' => [
                'required',
                'string',
                'max:255',
                new ProxyHost,
                Rule::unique('proxies', 'host')
                    ->where('port', $this->integer('port'))
                    ->where('username', $this->input('username', ''))
                    ->ignore($this->route('proxy')),
            ],
            'port' => ['required', 'integer', 'between:1,65535'],
            'username' => ['string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255'],
            'config' => ['nullable', 'array'],
        ];
    }

    public function messages(): array
    {
        return [
            'host.unique' => 'Proxy with this host, port, and username already exists.',
        ];
    }
}
