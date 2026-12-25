<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppQrResultDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WhatsAppQrResultDTO */
final class ReconnectWhatsAppResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'outcome' => $this->resource->outcome,
            'image' => $this->resource->image,
        ];
    }
}
