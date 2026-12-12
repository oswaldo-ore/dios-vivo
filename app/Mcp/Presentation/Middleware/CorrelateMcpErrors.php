<?php

declare(strict_types=1);

namespace App\Mcp\Presentation\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class CorrelateMcpErrors
{
    private const GENERIC_MESSAGE = 'Something went wrong while processing the request.';

    private const INTERNAL_ERROR = -32603;

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = (string) Str::uuid();
        Log::shareContext(['mcp_correlation_id' => $correlationId]);

        try {
            $response = $next($request);

            return $this->annotateJsonRpcError($response, $request, $correlationId);
        } catch (Throwable) {
            $this->logFailure($request, self::INTERNAL_ERROR);

            return $this->errorResponse(
                $this->requestId($request),
                self::INTERNAL_ERROR,
                self::GENERIC_MESSAGE,
                $correlationId,
            );
        } finally {
            Log::withoutContext(['mcp_correlation_id']);
            Log::flushSharedContext();
        }
    }

    private function annotateJsonRpcError(Response $response, Request $request, string $correlationId): Response
    {
        $contentType = (string) $response->headers->get('Content-Type', '');
        if (str_contains($contentType, 'text/event-stream')) {
            return $response;
        }

        $content = $response->getContent();
        if (! is_string($content) || $content === '') {
            return $response;
        }

        $payload = json_decode($content, true);
        if (! is_array($payload) || ! isset($payload['error']) || ! is_array($payload['error'])) {
            return $response;
        }

        $data = $payload['error']['data'] ?? [];
        if (! is_array($data)) {
            return $response;
        }

        $code = $payload['error']['code'] ?? null;
        if ($code === self::INTERNAL_ERROR) {
            $payload['error']['message'] = self::GENERIC_MESSAGE;
        }

        $data['correlation_id'] = $correlationId;
        $payload['error']['data'] = $data;
        $response->setContent(json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));
        $response->headers->remove('Content-Length');

        if (is_int($code)) {
            $this->logFailure($request, $code);
        }

        return $response;
    }

    private function errorResponse(int|string|null $id, int $code, string $message, string $correlationId): JsonResponse
    {
        return response()->json([
            'jsonrpc' => '2.0',
            'id' => $id,
            'error' => [
                'code' => $code,
                'message' => $message,
                'data' => ['correlation_id' => $correlationId],
            ],
        ]);
    }

    private function logFailure(Request $request, int $code): void
    {
        Log::warning('mcp.request_failed', [
            'jsonrpc_method' => $this->jsonRpcMethod($request),
            'error_code' => $code,
        ]);
    }

    private function jsonRpcMethod(Request $request): ?string
    {
        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || ! isset($payload['method']) || ! is_string($payload['method'])) {
            return null;
        }

        return substr($payload['method'], 0, 64);
    }

    private function requestId(Request $request): int|string|null
    {
        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || ! array_key_exists('id', $payload)) {
            return null;
        }

        $id = $payload['id'];

        return is_int($id) || is_string($id) ? $id : null;
    }
}
