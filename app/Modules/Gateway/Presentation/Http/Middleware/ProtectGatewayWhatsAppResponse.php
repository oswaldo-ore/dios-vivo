<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class ProtectGatewayWhatsAppResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        if ($response->getStatusCode() === 423) {
            // Laravel's JSON password-confirmation response does not set the return page.
            $request->session()->put('url.intended', route('admin.gateway.whatsapp.index'));
        }

        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('Pragma', 'no-cache');
        $response->headers->set('Expires', '0');

        return $response;
    }
}
