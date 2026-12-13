<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ShowWhatsAppPanelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'configured' => $this->resource->configured,
            'account_selected' => $this->resource->account_selected,
        ];
    }
}
