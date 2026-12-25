<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Modules\Gateway\Application\WhatsApp\Actions\ShowWhatsAppPanelAction;
use App\Modules\Gateway\Presentation\Http\Requests\ShowWhatsAppPanelRequest;
use App\Modules\Gateway\Presentation\Http\Resources\ShowWhatsAppPanelResource;
use Illuminate\Contracts\View\View;

final readonly class ShowWhatsAppPanelController
{
    public function __construct(private ShowWhatsAppPanelAction $showPanel) {}

    public function __invoke(ShowWhatsAppPanelRequest $request): View
    {
        $panel = new ShowWhatsAppPanelResource($this->showPanel->execute($request->toDto()));

        return view('admin.gateway.whatsapp.index', $panel->resolve($request));
    }
}
