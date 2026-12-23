<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\WhatsApp\DTOs\ReconnectWhatsAppDTO;

final class ReconnectWhatsAppRequest extends GatewayWhatsAppRequest
{
    public function rules(): array
    {
        return ReconnectWhatsAppDTO::rules();
    }
    public function messages(): array { return ReconnectWhatsAppDTO::messages(); }

    public function toDto(): ReconnectWhatsAppDTO
    {
        return ReconnectWhatsAppDTO::withoutValidation($this->validated());
    }
}
