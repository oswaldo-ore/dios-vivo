<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Tools\Finance;

use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use SensitiveParameter;

final class GatewayMcpReadResult
{
    // The Gateway limit is 256 KiB per response. Reserve space for the SDK envelope.
    private const MAX_STRUCTURED_BYTES = 250 * 1024;

    private const MAX_MIRRORED_BYTES = 64 * 1024;

    public static function make(#[SensitiveParameter] array $result): Response|ResponseFactory
    {
        $size = strlen(json_encode($result, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR));

        if ($size > self::MAX_STRUCTURED_BYTES) {
            return Response::error('result_limit');
        }

        if ($size > self::MAX_MIRRORED_BYTES) {
            // Avoid sending a second copy of the records as text; the structured result is intact.
            return Response::make(Response::text('Complete result is in structuredContent.'))
                ->withStructuredContent($result);
        }

        return Response::structured($result);
    }
}
