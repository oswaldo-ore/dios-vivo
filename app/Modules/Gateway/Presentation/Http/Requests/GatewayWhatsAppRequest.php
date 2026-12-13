<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

abstract class GatewayWhatsAppRequest extends FormRequest
{
    public function rules(): array
    {
        return [];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = [...array_keys($this->rules()), '_token'];
                if (array_diff(array_keys($this->all()), $allowed) !== []) {
                    $validator->errors()->add('request', 'Unexpected request field.');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(response()->json(
            ['code' => 'invalid_request'],
            422,
            ['Cache-Control' => 'no-store'],
        ));
    }
}
