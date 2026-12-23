<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginLinkInputDTO;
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
        return GatewayLoginLinkInputDTO::rules();
    }

    public function messages(): array
    {
        return GatewayLoginLinkInputDTO::messages();
    }

    public function after(): array
    {
        return [
            function (LaravelValidator $validator): void {
                if (array_diff_key($this->query->all(), ['token' => true]) !== []) {
                    $validator->errors()->add('token', $this->messages()['token']);
                }
            },
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(redirect('/admin/login'));
    }

    public function toDto(): GatewayLoginContextDTO
    {
        $input = GatewayLoginLinkInputDTO::withoutValidation($this->validated());
        [, $projectId, $integrationId, $challengeId, $channelIdentityId, $challenge] = explode('.', $input->token, 6);

        return GatewayLoginContextDTO::withoutValidation([
            'project_id' => $projectId,
            'integration_id' => $integrationId,
            'challenge_id' => $challengeId,
            'channel_identity_id' => $channelIdentityId,
            'challenge' => $challenge,
        ]);
    }
}
