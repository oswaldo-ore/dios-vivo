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
    public const ACTOR_FAILURE_ATTRIBUTE = self::class.'.actor_failure';

    private const GENERIC_MESSAGE = 'Something went wrong while processing the request.';

    private const INTERNAL_ERROR = -32603;

    public function handle(Request $request, Closure $next): Response
    {
        $correlationId = (string) Str::uuid();
        try {
            Log::shareContext(['mcp_correlation_id' => $correlationId]);
        } catch (Throwable) {
            // Correlation is still available locally if the logging sink is unavailable.
        }

        try {
            $response = $next($request);

            return $this->annotateJsonRpcError($response, $request, $correlationId);
        } catch (Throwable) {
            $this->logFailure($request, self::INTERNAL_ERROR, $correlationId);

            return $this->errorResponse(
                $this->requestId($request),
                self::INTERNAL_ERROR,
                self::GENERIC_MESSAGE,
                $correlationId,
            );
        } finally {
            $request->attributes->remove(self::ACTOR_FAILURE_ATTRIBUTE);
            try {
                Log::withoutContext(['mcp_correlation_id']);
                Log::flushSharedContext();
            } catch (Throwable) {
                // Logging cleanup must not mask the outcome of the request.
            }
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
        if (! is_array($payload)) {
            return $response;
        }

        if (($payload['result']['isError'] ?? null) === true) {
            $this->logToolFailure($request, $payload['result'], $correlationId);
            $meta = $payload['result']['_meta'] ?? [];
            if (is_array($meta)) {
                $payload['result']['_meta'] = [...$meta, 'correlation_id' => $correlationId];
                $this->replaceJson($response, $payload);
            }

            return $response;
        }

        if (! is_array($payload['error'] ?? null)) {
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
        $this->replaceJson($response, $payload);

        if (is_int($code)) {
            $this->logFailure($request, $code, $correlationId);
        }

        $this->logActorFailure($request, $correlationId);

        return $response;
    }

    private function replaceJson(Response $response, array $payload): void
    {
        $response->setContent(json_encode(
            $payload,
            JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES,
        ));
        $response->headers->remove('Content-Length');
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

    private function logFailure(Request $request, int $code, string $correlationId): void
    {
        $this->warn('mcp.request_failed', [
            'mcp_correlation_id' => $correlationId,
            'jsonrpc_method' => $this->jsonRpcMethod($request),
            'error_code' => $code,
        ]);
    }

    private function logActorFailure(Request $request, string $correlationId): void
    {
        $reason = $request->attributes->get(self::ACTOR_FAILURE_ATTRIBUTE);
        if (in_array($reason, ['rejected', 'expired', 'replayed', 'unavailable'], true)) {
            $this->warn('mcp.actor_assertion_failed', [
                'mcp_correlation_id' => $correlationId,
                'reason' => $reason,
            ]);
        }
    }

    private function logToolFailure(Request $request, array $result, string $correlationId): void
    {
        $payload = json_decode($request->getContent(), true);
        $tool = match ($payload['params']['name'] ?? null) {
            'list_categories' => 'list_categories',
            'create_category' => 'create_category',
            'get_balance' => 'get_balance',
            'list_movements' => 'list_movements',
            'register_income' => 'register_income',
            'register_expense' => 'register_expense',
            default => 'unknown',
        };
        $block = $result['content'][0] ?? [];
        $text = ($block['type'] ?? null) === 'text' ? ($block['text'] ?? null) : null;
        $reason = match ($text) {
            'idempotency_conflict' =>
                in_array($tool, ['create_category', 'register_income', 'register_expense'], true) ? $text : 'unknown',
            'category_parent_unavailable', 'category_disabled', 'category_write_unavailable' =>
                $tool === 'create_category' ? $text : 'unknown',
            'movement_write_unavailable', 'balance_out_of_range', 'category_not_found' =>
                in_array($tool, ['register_income', 'register_expense'], true) ? $text : 'unknown',
            'actor_required', 'invalid_arguments', 'invalid_period', 'result_limit', 'finance_read_unavailable',
            'business_uninitialized', 'business_balance_unavailable' => $text,
            default => 'unknown',
        };

        $this->warn('mcp.tool_failed', [
            'mcp_correlation_id' => $correlationId,
            'tool' => $tool,
            'reason' => $reason,
        ]);
    }

    private function warn(string $event, array $context): void
    {
        try {
            Log::warning($event, $context);
        } catch (Throwable) {
            // Telemetry is best-effort, including after a ledger transaction completes.
        }
    }

    private function jsonRpcMethod(Request $request): ?string
    {
        $payload = json_decode($request->getContent(), true);
        if (! is_array($payload) || ! isset($payload['method']) || ! is_string($payload['method'])) {
            return null;
        }

        return match ($payload['method']) {
            'initialize', 'notifications/initialized', 'ping', 'tools/list', 'tools/call' => $payload['method'],
            default => 'unknown',
        };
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
