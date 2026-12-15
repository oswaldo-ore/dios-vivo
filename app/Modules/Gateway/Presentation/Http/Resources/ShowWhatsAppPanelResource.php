<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

final class ShowWhatsAppPanelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $login = $this->resource->login;
        $mcp = $this->resource->mcp;
        $catalog = $this->resource->catalog;
        $agent = $this->resource->agent;

        return [
            'panel' => [
                'configured' => $this->resource->configured,
                'account_selected' => $this->resource->account_selected,
            ],
            'settings' => [
                'login' => $login === null ? null : ['loginUrl' => $login['login_url'], 'etag' => $login['etag']],
                'mcp' => $mcp === null ? null : [
                    'url' => $mcp['url'],
                    'credentialConfigured' => $mcp['credential_configured'],
                    'etag' => $mcp['etag'],
                ],
                'catalog' => $catalog === null ? null : [
                    'status' => $catalog['status'],
                    'tools' => array_map(static fn (array $tool): array => [
                        'name' => $tool['name'],
                        'description' => $tool['description'],
                        'inputSchema' => $tool['input_schema'],
                    ], $catalog['tools']),
                ],
                'agent' => $agent === null ? null : [
                    'name' => $agent['name'], 'prompt' => $agent['prompt'], 'etag' => $agent['etag'],
                ],
            ],
        ];
    }
}
