<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class RegisterMovementBatchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return RegisterMovementBatchDTO::rules();
    }

    public function messages(): array
    {
        return RegisterMovementBatchDTO::messages();
    }

    public function validationData(): array
    {
        return ['user_id' => (string) $this->user()?->getRawOriginal('id')] + $this->getInputSource()->all();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($this->has('user_id')) {
                    $validator->errors()->add('request', 'La identidad se obtiene de la sesión.');
                }

                if ($this->query->has('idempotency_key')) {
                    $validator->errors()->add('idempotency_key', 'Envíe la clave de idempotencia en el cuerpo de la solicitud.');
                }

                if (! $this->isJson() || $validator->errors()->isNotEmpty()) {
                    return;
                }

                // Laravel's associative decoding can make JSON objects look like lists.
                $movements = json_decode($this->getContent())->movements ?? null;
                if (! is_array($movements)) {
                    $validator->errors()->add('movements', 'Los movimientos deben enviarse como una lista JSON.');

                    return;
                }

                foreach ($movements as $index => $movement) {
                    if (isset($movement->more_description) && ! is_array($movement->more_description)) {
                        $validator->errors()->add("movements.{$index}.more_description", 'Los detalles deben enviarse como una lista JSON.');
                    }
                }
            },
        ];
    }

    public function toDto(): RegisterMovementBatchDTO
    {
        return RegisterMovementBatchDTO::withoutValidation($this->validated());
    }
}
