<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\Process\Process;

function durablyWriteFinanceInChild(
    string $lane, string $userId, int $categoryId, string $amount, string $key, string $pat,
): Process
{
    $program = <<<'PHP'
        require 'vendor/autoload.php';
        $app = (new class('test') extends Tests\TestCase {})->createApplication();
        $actor = App\Models\User::query()->findOrFail($argv[2]);
        $bindings = [
            'date' => '2026-01-15',
            'category_id' => (int) $argv[3],
            'amount' => $argv[4],
            'description' => 'Synthetic concurrent entry',
        ];
        $database = $app->make('db')->connection();
        $database->statement('SET SESSION innodb_lock_wait_timeout = 12');
        $database->beforeExecuting(static function (string $query): void {
            if (str_contains(strtolower($query), '`businesses`') && str_contains(strtolower($query), 'for update')) {
                echo "locking\n";
                flush();
            }
        });

        if ($argv[1] === 'web') {
            Illuminate\Support\Facades\Auth::guard('web')->setUser($actor);
            $request = Illuminate\Http\Request::create(
                '/admin/book',
                'POST',
                parameters: ['books' => json_encode([$bindings + ['type' => 'ingreso', 'more_description' => []]], JSON_THROW_ON_ERROR)],
                server: ['HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest', 'HTTP_ACCEPT' => 'application/json'],
            );
            $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
            if ($response->getStatusCode() !== 200) {
                exit(1);
            }
            echo "web committed\n";
            return;
        }

        $encode = static fn (string $data): string => rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
        $key = str_repeat('dv06', 8);
        $audience = 'https://dios-vivo.example.test/mcp/dios-vivo';
        $connection = 'synthetic-concurrent-connection';
        $app->make('config')->set('gateway.mcp', [
            'audience' => $audience, 'connection_id' => $connection, 'assertion_key' => $encode($key),
        ]);
        $args = $bindings + ['idempotency_key' => $argv[5]];
        ksort($args, SORT_STRING);
        $now = time();
        $signed = 'v1.'.$encode(json_encode([
            'iss' => 'gateway', 'aud' => $audience, 'projectId' => 'synthetic-concurrent-project',
            'connectionId' => $connection, 'sessionId' => 'synthetic-session', 'sub' => 'synthetic-gateway-user',
            'externalSubject' => 'dios-vivo:user:'.$actor->gatewayActorId(), 'tool' => 'register_income',
            'scopes' => ['finance:write'], 'executionKey' => $argv[5], 'iat' => $now, 'exp' => $now + 60,
            'jti' => (string) Illuminate\Support\Str::uuid(),
            'argumentsHash' => hash('sha256', json_encode($args, JSON_THROW_ON_ERROR)),
        ], JSON_THROW_ON_ERROR));
        $assertion = $signed.'.'.$encode(hash_hmac('sha256', $signed, $key, true));
        $request = Illuminate\Http\Request::create('/mcp/dios-vivo', 'POST', server: [
            'HTTP_AUTHORIZATION' => 'Bearer '.getenv('DV06_CONCURRENCY_SYNTHETIC_PAT'),
            'HTTP_ACCEPT' => 'application/json, text/event-stream',
            'HTTP_MCP_PROTOCOL_VERSION' => '2025-11-25',
            'CONTENT_TYPE' => 'application/json',
        ], content: json_encode([
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => 'register_income', 'arguments' => $args, '_meta' => ['gateway/actor-assertion' => $assertion]],
        ], JSON_THROW_ON_ERROR));
        $response = $app->make(Illuminate\Contracts\Http\Kernel::class)->handle($request);
        $result = json_decode($response->getContent(), true, flags: JSON_THROW_ON_ERROR)['result'] ?? null;
        if ($response->getStatusCode() !== 200 || ($result['isError'] ?? true)) {
            exit(1);
        }
        echo 'result ', json_encode($result['structuredContent'], JSON_THROW_ON_ERROR), "\n";
        PHP;

    return new Process(
        [PHP_BINARY, '-r', $program, '--', $lane, $userId, (string) $categoryId, $amount, $key],
        base_path(),
        env: ['DV06_CONCURRENCY_SYNTHETIC_PAT' => $pat],
        timeout: 20,
    );
}

it('serializes overlapping MCP and web writes without lost money or duplicate movements', function (string $scenario): void {
    $db = DB::connection();
    expect($db->getDatabaseName())->toBe('dios_vivo_testing')
        ->and($db->getDriverName())->toBe('mysql')
        ->and($db->transactionLevel())->toBe(0);

    foreach (['businesses', 'books', 'users', 'categories', 'mcp_idempotency_records', 'gateway_integrations', 'mcp_actor_replays'] as $table) {
        if ($db->table($table)->exists()) {
            $this->fail('Concurrent writes require the exclusively reserved, empty MySQL test ledger.');
        }
    }

    $businessId = $categoryId = null;
    $integration = null;
    $actors = $processes = [];
    $marker = (string) Str::uuid();

    try {
        $businessId = $db->table('businesses')->insertGetId(['saldo_total' => '0.00']);
        $categoryId = $db->table('categories')->insertGetId(['name' => 'Synthetic concurrent category']);
        foreach (['first', 'second'] as $name) {
            $actors[] = $db->table('users')->insertGetId([
                'name' => 'Synthetic', 'last_name' => 'Concurrent actor', 'ci' => "$name-$marker",
                'email' => "$name-$marker@example.test", 'telephone' => '0000000000', 'password' => 'unused',
            ]);
        }
        $integration = GatewayIntegration::query()->create([
            'project_key' => 'synthetic-concurrent-project-key',
            'gateway_project_id' => 'synthetic-concurrent-project',
            'admin_bearer' => 'synthetic-concurrent-admin-bearer',
        ]);
        [, $pat] = explode('|', $integration->createToken('synthetic-concurrent-mcp', [GatewayIntegration::MCP_CALL])->plainTextToken, 2);

        $processes = [
            durablyWriteFinanceInChild('mcp', (string) $actors[0], $categoryId, '0.10', 'first-key', $pat),
            $scenario === 'same-key'
                ? durablyWriteFinanceInChild('mcp', (string) $actors[0], $categoryId, '0.10', 'first-key', $pat)
                : durablyWriteFinanceInChild($scenario === 'legacy' ? 'web' : 'mcp', (string) $actors[1], $categoryId, '0.20', 'second-key', $pat),
        ];

        // Both children enter real independent transactions and reach the same row lock.
        $db->beginTransaction();
        $db->table('businesses')->where('id', $businessId)->lockForUpdate()->first();
        foreach ($processes as $process) {
            $process->start();
        }
        foreach ($processes as $process) {
            expect($process->waitUntil(static fn (string $type, string $output): bool =>
                $type === Process::OUT && str_contains($output, 'locking')))->toBeTrue();
        }
        $db->commit();

        foreach ($processes as $process) {
            $process->wait();
            expect($process->getExitCode())->toBe(0);
        }

        $books = $db->table('books')->where('category_id', $categoryId)->orderBy('id')->get(['user_id', 'haber']);
        $receipts = $db->table('mcp_idempotency_records')->where('business_id', $businessId)->count();
        $balance = $db->table('businesses')->where('id', $businessId)->value('saldo_total');

        if ($scenario === 'same-key') {
            expect($books)->toHaveCount(1)
                ->and((string) $books[0]->user_id)->toBe((string) $actors[0])
                ->and($books[0]->haber)->toBe('0.10')
                ->and($receipts)->toBe(1)
                ->and($balance)->toBe('0.10')
                ->and($processes[0]->getOutput())->toBe($processes[1]->getOutput());
        } else {
            $amounts = $books->pluck('haber', 'user_id');
            expect($books)->toHaveCount(2)
                ->and($amounts[$actors[0]])->toBe('0.10')
                ->and($amounts[$actors[1]])->toBe('0.20')
                ->and($receipts)->toBe($scenario === 'legacy' ? 1 : 2)
                ->and($balance)->toBe('0.30');
        }
    } finally {
        if ($db->transactionLevel() > 0) {
            $db->rollBack();
        }
        foreach ($processes as $process) {
            $process->stop();
        }
        if ($integration !== null) {
            $integration->tokens()->delete();
            $db->table('mcp_actor_replays')->where('integration_id', $integration->getKey())->delete();
            $integration->delete();
        }
        if ($businessId !== null) {
            $db->table('mcp_idempotency_records')->where('business_id', $businessId)->whereIn('user_id', $actors)->delete();
            $db->table('businesses')->where('id', $businessId)->delete();
        }
        if ($categoryId !== null) {
            $db->table('books')->where('category_id', $categoryId)->whereIn('user_id', $actors)->delete();
            $db->table('categories')->where('id', $categoryId)->delete();
        }
        $db->table('users')->whereIn('id', $actors)->delete();
    }
})->with(['same-key', 'distinct-keys', 'legacy'])
    ->skip(getenv('DV06_WRITE_CONCURRENCY') !== '1', 'Requires the exclusive guarded MySQL test ledger.');
