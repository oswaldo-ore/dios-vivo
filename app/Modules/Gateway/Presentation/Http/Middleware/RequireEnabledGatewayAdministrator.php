<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Middleware;

use Closure;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final readonly class RequireEnabledGatewayAdministrator
{
    public const ABILITY = 'manage-gateway-whatsapp';

    public function __construct(private Gate $gate) {}

    public function handle(Request $request, Closure $next): Response
    {
        $this->gate->authorize(self::ABILITY);

        return $next($request);
    }
}
