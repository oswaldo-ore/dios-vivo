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

    public static function make(#[SensitiveParameter] array $result, #[SensitiveParameter] string $summary): Response|ResponseFactory
    {
        $json = json_encode($result, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $size = strlen($json);

        if ($size > self::MAX_STRUCTURED_BYTES) {
            return Response::error('result_limit');
        }

        $mirror = $size > self::MAX_MIRRORED_BYTES ? 'Complete result is in structuredContent.' : $json;
        return Response::make([Response::text($mirror), Response::text($summary)])
            ->withStructuredContent($result);
    }
}
