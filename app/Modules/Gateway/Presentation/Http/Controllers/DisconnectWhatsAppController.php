<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\WhatsApp\Actions\DisconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;
use App\Modules\Gateway\Presentation\Http\Requests\DisconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Resources\DisconnectWhatsAppResource;

final readonly class DisconnectWhatsAppController
{
    public function __construct(private DisconnectWhatsAppAction $disconnect) {}

    public function __invoke(DisconnectWhatsAppRequest $request): DisconnectWhatsAppResource
    {
        return new DisconnectWhatsAppResource($this->disconnect->execute(
            DisconnectWhatsAppDTO::from(['expected_generation' => (int) $request->validated('expected_generation')]),
        ));
    }
}
