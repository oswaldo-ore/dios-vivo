<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppStatusResultDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WhatsAppStatusResultDTO */
final class GetWhatsAppStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'state' => $this->resource->state->value,
            'pending' => $this->resource->pending,
        ];
    }
}
