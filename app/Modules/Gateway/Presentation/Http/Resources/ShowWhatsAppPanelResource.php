<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use App\Modules\Gateway\Application\WhatsApp\DTOs\WhatsAppPanelResultDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin WhatsAppPanelResultDTO */
final class ShowWhatsAppPanelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $mcp = $this->resource->mcp;

        return [
            'panel' => [
                'configured' => $this->resource->configured,
                'account_selected' => $this->resource->account_selected,
                'tab' => $this->resource->tab,
                'state' => $this->resource->status?->state->value ?? 'UNKNOWN',
                'pending' => $this->resource->status?->pending,
            ],
            'settings' => [
                'mcp' => $mcp === null ? null : [
                    'url' => $mcp->url,
                    'credentialConfigured' => $mcp->credential_configured,
                    'etag' => $mcp->etag,
                ],
            ],
        ];
    }
}
