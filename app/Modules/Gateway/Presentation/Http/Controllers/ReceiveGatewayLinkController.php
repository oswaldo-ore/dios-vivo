<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Gateway\Application\Login\Actions\StoreGatewayLoginContextAction;
use App\Modules\Gateway\Presentation\Http\Requests\StoreGatewayLoginContextRequest;
use Illuminate\Http\RedirectResponse;

final class ReceiveGatewayLinkController extends Controller
{
    public function __construct(private readonly StoreGatewayLoginContextAction $storeContext) {}

    public function __invoke(StoreGatewayLoginContextRequest $request): RedirectResponse
    {
        if (! $this->storeContext->execute($request->toDto())) {
            return redirect('/admin/login')->with('gateway_link_result', 'unavailable');
        }
        return redirect('/admin/login');
    }
}
