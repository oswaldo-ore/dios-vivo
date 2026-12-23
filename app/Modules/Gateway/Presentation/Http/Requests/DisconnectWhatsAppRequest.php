<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\WhatsApp\DTOs\DisconnectWhatsAppDTO;

final class DisconnectWhatsAppRequest extends GatewayWhatsAppRequest
{
    public function rules(): array
    {
        return DisconnectWhatsAppDTO::rules();
    }
    public function messages(): array { return DisconnectWhatsAppDTO::messages(); }

    public function toDto(): DisconnectWhatsAppDTO
    {
        return DisconnectWhatsAppDTO::withoutValidation($this->validated());
    }
}
