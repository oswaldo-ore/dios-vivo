<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginCallbackDTO;

interface GatewayLoginCallbackEncoderInterface
{
    /** Encode the exact C03 callback bytes that retries must reuse. */
    public function encode(GatewayLoginCallbackDTO $callback): string;
}
