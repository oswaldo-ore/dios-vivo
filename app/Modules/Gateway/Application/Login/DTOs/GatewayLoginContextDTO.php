<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Login\DTOs;

use App\Shared\DTOs\BaseDTO;
use SensitiveParameter;

final readonly class GatewayLoginContextDTO extends BaseDTO
{
    public static function rules(): array
    {
        $uuid = 'regex:/\A(?!00000000-0000-0000-0000-000000000000\z)[0-9a-f]{8}-[0-9a-f]{4}-[1-8][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}\z/';

        return [
            'projectId' => ['required', 'string', $uuid],
            'integrationId' => ['required', 'string', $uuid],
            'challengeId' => ['required', 'string', $uuid],
            'channelIdentityId' => ['required', 'string', $uuid],
            'challenge' => ['required', 'string', 'regex:/\A[A-Za-z0-9_-]{43}\z/'],
        ];
    }

    public static function messages(): array
    {
        return [];
    }

    public function __construct(
        public string $project_id,
        public string $integration_id,
        public string $challenge_id,
        public string $channel_identity_id,
        #[SensitiveParameter] public string $challenge,
        public int $received_at = 0,
        public int $expires_at = 0,
    ) {}
}
