<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\Settings\DTOs\UpdateGatewayProjectSettingsDTO;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

final class UpdateGatewayProjectSettingsRequest extends FormRequest
{
    private function fields(): array
    {
        return match ($this->route('section')) {
            'login' => ['login_url' => 'login_url'],
            'mcp' => ['url' => 'url', 'technical_credential' => 'technical_credential'],
            'agent' => ['name' => 'name', 'prompt' => 'prompt'],
        } + ['etag' => 'etag'];
    }

    public function rules(): array
    {
        return UpdateGatewayProjectSettingsDTO::rules($this->route('section'));
    }

    public function validationData(): array
    {
        $body = $this->isJson() ? $this->json()->all() : $this->request->all();
        $data = [];
        foreach ($this->fields() as $formField => $field) {
            if (array_key_exists($formField, $body)) {
                $data[$field] = $body[$formField];
            }
        }

        return $data;
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $allowed = [...array_keys($this->fields()), '_token', '_method'];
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
            ->with('gateway_settings_tab', $this->route('section'))
            ->with('gateway_settings_status', 'invalid'));
    }
}
