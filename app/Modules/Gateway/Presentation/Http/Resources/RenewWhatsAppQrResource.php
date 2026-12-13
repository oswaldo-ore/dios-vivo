<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Application\Contracts\GatewayQrEncoder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use SensitiveParameter;

final class RenewWhatsAppQrResource extends JsonResource
{
    public function __construct(#[SensitiveParameter] array $resource, private readonly GatewayQrEncoder $encoder)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        return [
            'image' => $this->encoder->toImage($this->resource['qr']),
            'state' => $this->resource['state'],
            'expires_at' => $this->resource['expires_at'],
        ];
    }
}
