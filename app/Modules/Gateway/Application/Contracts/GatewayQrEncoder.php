<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Application\Contracts;

use App\Modules\Gateway\Application\Exceptions\GatewayAssistantException;
use SensitiveParameter;

interface GatewayQrEncoder
{
    /**
     * Return a transient, locally produced image data URI. Treat both the input
     * and the resulting image as secrets; never persist or log them.
     *
     * @throws GatewayAssistantException
     */
    public function toImage(#[SensitiveParameter] string $qr): string;
}
