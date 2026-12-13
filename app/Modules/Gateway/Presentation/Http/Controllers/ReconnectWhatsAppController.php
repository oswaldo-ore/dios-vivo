<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\WhatsApp\Actions\ReconnectWhatsAppAction;
use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;
use App\Modules\Gateway\Presentation\Http\Requests\ReconnectWhatsAppRequest;
use App\Modules\Gateway\Presentation\Http\Resources\ReconnectWhatsAppResource;

final readonly class ReconnectWhatsAppController
{
    public function __construct(private ReconnectWhatsAppAction $reconnect) {}

    public function __invoke(ReconnectWhatsAppRequest $request): ReconnectWhatsAppResource
    {
        return new ReconnectWhatsAppResource($this->reconnect->execute(
            ReconnectWhatsAppDTO::from(['expected_generation' => (int) $request->validated('expected_generation')]),
        ));
    }
}
