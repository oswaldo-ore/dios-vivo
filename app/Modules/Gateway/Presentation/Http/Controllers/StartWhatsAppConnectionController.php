<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\WhatsApp\Actions\StartWhatsAppConnectionAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\StartWhatsAppConnectionDTO;
use App\Modules\Gateway\Presentation\Http\Requests\StartWhatsAppConnectionRequest;
use App\Modules\Gateway\Presentation\Http\Resources\StartWhatsAppConnectionResource;

final readonly class StartWhatsAppConnectionController
{
    public function __construct(private StartWhatsAppConnectionAction $startConnection) {}

    public function __invoke(StartWhatsAppConnectionRequest $request): StartWhatsAppConnectionResource
    {
        return new StartWhatsAppConnectionResource($this->startConnection->execute(
            StartWhatsAppConnectionDTO::from($request->validated()),
        ));
    }
}
