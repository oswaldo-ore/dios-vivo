<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Infrastructure\Adapters;

use App\Modules\Gateway\Application\Contracts\GatewayLoginCallbackEncoderInterface;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginCallbackDTO;

final readonly class GatewayLoginCallbackEncoder implements GatewayLoginCallbackEncoderInterface
{
    public function encode(GatewayLoginCallbackDTO $callback): string
    {
        return json_encode([
            'challengeId' => $callback->challenge_id,
            'channelIdentityId' => $callback->channel_identity_id,
            'challenge' => $callback->challenge,
            'externalSubject' => $callback->external_subject,
            'delegatedToken' => $callback->delegated_token,
            'delegatedTokenExpiresAt' => $callback->delegated_token_expires_at,
        ], JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
