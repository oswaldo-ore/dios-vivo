<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\WhatsApp\Actions\RenewWhatsAppQrAction;
use App\Modules\Gateway\Presentation\Http\Requests\RenewWhatsAppQrRequest;
use App\Modules\Gateway\Presentation\Http\Resources\RenewWhatsAppQrResource;

final readonly class RenewWhatsAppQrController
{
    public function __construct(private RenewWhatsAppQrAction $renewQr, private GatewayQrEncoder $encoder) {}

    public function __invoke(RenewWhatsAppQrRequest $request): RenewWhatsAppQrResource
    {
        return new RenewWhatsAppQrResource($this->renewQr->execute(), $this->encoder);
    }
}
