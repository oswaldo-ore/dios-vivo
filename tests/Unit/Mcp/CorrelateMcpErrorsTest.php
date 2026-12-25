<?php

declare(strict_types=1);

use App\Mcp\Presentation\Middleware\CorrelateMcpErrors;
use Illuminate\Config\Repository;
use Illuminate\Container\Container;
use Illuminate\Contracts\Log\ContextLogProcessor;
use Illuminate\Events\Dispatcher;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Log\LogManager;
use Illuminate\Log\Context\ContextLogProcessor as LaravelContextLogProcessor;
use Illuminate\Support\Facades\Facade;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Monolog\Handler\TestHandler;
use Monolog\Logger;

it('correlates MCP errors without replacing or flushing shared logger context', function (
    array $payload,
    string $correlationPath,
    string $event,
): void {
    $container = new class extends Container
    {
        public function runningUnitTests(): bool
        {
            return true;
        }
    };
    $container->instance('events', new Dispatcher($container));
    $container->bind(ContextLogProcessor::class, LaravelContextLogProcessor::class);
    $container->instance('config', new Repository([
        'logging' => [
            'default' => 'memory',
            'channels' => ['memory' => ['driver' => 'memory']],
        ],
    ]));
    $handler = new TestHandler;
    $manager = new LogManager($container);
    $manager->extend('memory', static fn () => new Logger('memory', [$handler]));
    $container->instance('log', $manager);
    $previousApplication = Facade::getFacadeApplication();
    Log::clearResolvedInstance('log');
    Facade::setFacadeApplication($container);

    try {
        $outerContext = ['outer_context' => 'retained', 'mcp_correlation_id' => 'outer-correlation'];
        Log::shareContext($outerContext);
        $request = Request::create('/mcp/dios-vivo', 'POST', content: json_encode([
            'jsonrpc' => '2.0', 'id' => 17, 'method' => 'tools/call', 'params' => ['name' => 'register_movements'],
        ], JSON_THROW_ON_ERROR));

        $response = (new CorrelateMcpErrors)->handle($request, function () use ($outerContext, $payload): JsonResponse {
            expect(Log::sharedContext())->toBe($outerContext);

            return new JsonResponse($payload);
        });

        $body = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR);
        $id = data_get($body, $correlationPath);
        $records = $handler->getRecords();
        expect($response->getStatusCode())->toBe(200)
            ->and($body['id'])->toBe(17)
            ->and(Str::isUuid($id))->toBeTrue()
            ->and(Log::sharedContext())->toBe($outerContext)
            ->and($records)->toHaveCount(1)
            ->and($records[0]->message)->toBe($event)
            ->and($records[0]->context['outer_context'])->toBe('retained')
            ->and($records[0]->context['mcp_correlation_id'])->toBe($id);

        if ($event === 'mcp.request_failed') {
            expect($body['error']['code'])->toBe(-32603)
                ->and($body['error']['message'])->toBe('Something went wrong while processing the request.')
                ->and($records[0]->context['error_code'])->toBe(-32603);
        } else {
            expect($body['result']['content'])->toBe($payload['result']['content'])
                ->and($body['result']['_meta']['preserved'])->toBeTrue()
                ->and($records[0]->context['reason'])->toBe('invalid_arguments');
        }
    } finally {
        Log::clearResolvedInstance('log');
        Facade::setFacadeApplication($previousApplication);
    }
})->with([
    'redacted protocol error' => [
        ['jsonrpc' => '2.0', 'id' => 17, 'error' => ['code' => -32603, 'message' => 'synthetic internal detail']],
        'error.data.correlation_id',
        'mcp.request_failed',
    ],
    'tool error with existing metadata' => [
        ['jsonrpc' => '2.0', 'id' => 17, 'result' => [
            'isError' => true,
            'content' => [['type' => 'text', 'text' => 'invalid_arguments']],
            '_meta' => ['preserved' => true],
        ]],
        'result._meta.correlation_id',
        'mcp.tool_failed',
    ],
]);
