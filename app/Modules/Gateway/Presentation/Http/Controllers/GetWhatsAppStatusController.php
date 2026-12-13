<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\WhatsApp\Actions\GetWhatsAppStatusAction;
use App\Modules\Gateway\Presentation\Http\Requests\GetWhatsAppStatusRequest;
use App\Modules\Gateway\Presentation\Http\Resources\GetWhatsAppStatusResource;

final readonly class GetWhatsAppStatusController
{
    public function __construct(private GetWhatsAppStatusAction $status) {}

    public function __invoke(GetWhatsAppStatusRequest $request): GetWhatsAppStatusResource
    {
        return new GetWhatsAppStatusResource($this->status->execute());
    }
}
