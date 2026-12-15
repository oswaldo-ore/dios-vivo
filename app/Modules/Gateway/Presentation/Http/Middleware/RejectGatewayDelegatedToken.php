<?php

declare(strict_types=1);

namespace App\Modules\Gateway\Presentation\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\Sanctum;
use Symfony\Component\HttpFoundation\Response;

final class RejectGatewayDelegatedToken
{
    public function handle(Request $request, Closure $next): Response
    {
        // D03 currently registers MCP outside the web/api groups. Preserve the
        // direct MCP validator if the registration is ever composed differently.
        if ($request->is('mcp/dios-vivo')) {
            return $next($request);
        }

        $headers = $request->headers->all('authorization');
        if (count($headers) > 1) {
            return response()->json(['message' => 'Ambiguous authorization header.'], 400);
        }

        $bearer = is_callable(Sanctum::$accessTokenRetrievalCallback)
            ? (string) (Sanctum::$accessTokenRetrievalCallback)($request)
            : $request->bearerToken();
        if (! is_string($bearer) || $bearer === '') {
            return $next($request);
        }

        if (str_contains($bearer, '|')) {
            $model = new Sanctum::$personalAccessTokenModel;
            if ($model->getKeyType() === 'int') {
                [$id, $secret] = explode('|', $bearer, 2);
                if (! ctype_digit($id) || empty($secret)) {
                    return $next($request);
                }
            }
        }

        if (count($headers) === 0 && ! is_callable(Sanctum::$accessTokenRetrievalCallback)) {
            return $next($request);
        }

        try {
            $model_class = Sanctum::$personalAccessTokenModel;
            $token = $model_class::findToken($bearer);
        } catch (\Throwable) {
            return response()->json(['message' => 'Authentication unavailable.'], 503);
        }

        if (! $token instanceof $model_class || $token->name !== 'gateway-mcp') {
            return $next($request);
        }

        return response()->json(['message' => 'This credential is not valid for this route.'], 403);
    }
}
