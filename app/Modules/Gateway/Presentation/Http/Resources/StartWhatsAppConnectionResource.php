<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Domain\Enums\WhatsAppAccountStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WhatsAppAccountStatus */
final class StartWhatsAppConnectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return ['state' => $this->resource->value];
    }
}
