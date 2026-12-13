<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use App\Modules\Gateway\Application\WhatsApp\Actions\ShowWhatsAppQrAction;
use App\Modules\Gateway\Presentation\Http\Requests\ShowWhatsAppQrRequest;
use App\Modules\Gateway\Presentation\Http\Resources\ShowWhatsAppQrResource;

final readonly class ShowWhatsAppQrController
{
    public function __construct(private ShowWhatsAppQrAction $showQr, private GatewayQrEncoder $encoder) {}

    public function __invoke(ShowWhatsAppQrRequest $request): ShowWhatsAppQrResource
    {
        return new ShowWhatsAppQrResource($this->showQr->execute(), $this->encoder);
    }
}
