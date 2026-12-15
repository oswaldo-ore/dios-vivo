<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Validator as LaravelValidator;

final class StoreGatewayLoginContextRequest extends FormRequest
{
    public function validationData(): array
    {
        return $this->query->all();
    }

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'token' => [
                'required',
                'string',
                'max:256',
                'regex:/\Agw1\.[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\.[A-Za-z0-9_-]{43}\z/',
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (LaravelValidator $validator): void {
                $token = $this->query('token');
                if (! is_string($token)) {
                    return;
                }
                $parts = explode('.', $token);
                $challenge = $parts[5] ?? '';
                $decoded = base64_decode(strtr($challenge, '-_', '+/').'=', true);
                if (! is_string($decoded)
                    || strlen($decoded) !== 32
                    || rtrim(strtr(base64_encode($decoded), '+/', '-_'), '=') !== $challenge
                    || array_keys($this->query->all()) !== ['token']) {
                    $validator->errors()->add('token', 'Invalid link.');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(redirect('/admin/login'));
    }
}
