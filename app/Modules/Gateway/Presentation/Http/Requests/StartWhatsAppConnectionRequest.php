<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Requests;

use App\Modules\Gateway\Application\WhatsApp\DTOs\StartWhatsAppConnectionDTO;

final class StartWhatsAppConnectionRequest extends GatewayWhatsAppRequest
{
    public function rules(): array
    {
        return StartWhatsAppConnectionDTO::rules();
    }
    public function messages(): array { return StartWhatsAppConnectionDTO::messages(); }
}
