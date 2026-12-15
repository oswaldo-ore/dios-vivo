<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\Gateway\Application\Login\Actions\StoreGatewayLoginContextAction;
use App\Modules\Gateway\Application\Login\DTOs\GatewayLoginContextDTO;
use App\Modules\Gateway\Presentation\Http\Requests\StoreGatewayLoginContextRequest;
use Illuminate\Http\RedirectResponse;

final class ReceiveGatewayLinkController extends Controller
{
    public function __construct(private readonly StoreGatewayLoginContextAction $storeContext) {}

    public function __invoke(StoreGatewayLoginContextRequest $request): RedirectResponse
    {
        $parts = explode('.', $request->validated('token'));
        $context = new GatewayLoginContextDTO(
            $parts[1],
            $parts[2],
            $parts[3],
            $parts[4],
            $parts[5],
        );

        $result = $this->storeContext->execute($context);
        if ($result['status'] !== 'stored') {
            return redirect('/admin/login')->with('gateway_link_result', 'unavailable');
        }
        return redirect('/admin/login');
    }
}
