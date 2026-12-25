<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class UpdateGatewayProjectSettingsRequest extends FormRequest
{
    public function rules(): array
    {
        return UpdateGatewayProjectSettingsDTO::rules();
    }

    public function messages(): array
    {
        return UpdateGatewayProjectSettingsDTO::messages();
    }

    public function toDto(): UpdateGatewayProjectSettingsDTO
    {
        return UpdateGatewayProjectSettingsDTO::withoutValidation($this->validated());
    }

    public function validationData(): array
    {
        return $this->getInputSource()->all();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = [...array_keys($this->rules()), '_token', '_method'];
                if ($this->query->count() !== 0 || array_diff(array_keys($this->all()), $allowed) !== []) {
                    $validator->errors()->add('request', 'Unexpected request field.');
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        // Do not use Laravel's automatic input flashing for this write-only credential form.
        throw new HttpResponseException(redirect()
            ->route('admin.gateway.whatsapp.index', status: 303, headers: ['Cache-Control' => 'no-store, private'])
            ->with('gateway_settings_tab', 'mcp')
            ->with('gateway_settings_status', 'invalid'));
    }
}
