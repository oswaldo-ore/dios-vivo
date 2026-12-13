<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class StartWhatsAppConnectionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'state' => $this->resource['state'],
            'generation' => $this->resource['generation'],
            'provider' => $this->resource['provider'],
            'connection_method' => $this->resource['connection_method'],
        ];
    }
}
