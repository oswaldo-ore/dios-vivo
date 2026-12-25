<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$replayRetirementCandidate = dirname(__DIR__, 3)
    .'/database/migrations/2026_12_23_000001_drop_mcp_actor_replays_table.php';
$approvedReplayRetirementHash = getenv('MCP03_REPLAY_RETIREMENT_APPROVED_SHA256');
$replayRetirementApproved = is_string($approvedReplayRetirementHash)
    && preg_match('/\A[0-9a-f]{64}\z/', $approvedReplayRetirementHash) === 1
    && is_file($replayRetirementCandidate)
    && hash_equals($approvedReplayRetirementHash, hash_file('sha256', $replayRetirementCandidate) ?: '');

it('retires only the empty historical replay table and restores its exact schema on rollback', function () use (
    $replayRetirementCandidate,
    $approvedReplayRetirementHash,
): void {
    $table = 'mcp_actor_replays';
    $connection = DB::connection('mysql');
    $server = $connection->selectOne('SELECT DATABASE() AS schema_name, VERSION() AS version, @@SESSION.sql_mode AS sql_mode');
    expect(hash_file('sha256', $replayRetirementCandidate))->toBe($approvedReplayRetirementHash)
        ->and($server->schema_name)->toBe('dios_vivo_testing')
        ->and($server->version)->toStartWith('8.')
        ->and($server->sql_mode)->toMatch('/\bSTRICT_(?:TRANS|ALL)_TABLES\b/')
        ->and($connection->transactionLevel())->toBe(0)
        ->and(Schema::hasTable($table))->toBeTrue()
        ->and($connection->table($table)->count())->toBe(0)
        ->and($connection->table('gateway_integrations')->count())->toBe(0);

    $schema = $server->schema_name;
    expect($connection->table('information_schema.KEY_COLUMN_USAGE')
        ->where('REFERENCED_TABLE_SCHEMA', $schema)->where('REFERENCED_TABLE_NAME', $table)->count())->toBe(0)
        ->and($connection->table('information_schema.TRIGGERS')
            ->where('EVENT_OBJECT_SCHEMA', $schema)->where('EVENT_OBJECT_TABLE', $table)->count())->toBe(0);

    $snapshot = static function () use ($connection, $schema, $table): array {
        $definitions = [];
        foreach (['gateway_integrations', 'mcp_idempotency_records', 'category_creation_receipts'] as $protectedTable) {
            $definitions[$protectedTable] = (array) $connection->selectOne("SHOW CREATE TABLE `{$protectedTable}`");
        }

        return [
            'tables' => $connection->table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', $schema)->where('TABLE_NAME', '!=', $table)
                ->orderBy('TABLE_NAME')->pluck('TABLE_NAME')->all(),
            'schema' => $definitions,
            'ledger' => $connection->table('migrations')->orderBy('id')->get()
                ->map(static fn (object $row): array => (array) $row)->all(),
        ];
    };
    $before = $snapshot();
    expect($before['ledger'])->toHaveCount(28)
        ->and(array_column($before['ledger'], 'migration'))->toContain('2026_12_13_000001_create_mcp_actor_replays_table')
        ->and(array_column($before['ledger'], 'migration'))->not->toContain(basename($replayRetirementCandidate, '.php'));

    $originalDefinition = (array) $connection->selectOne('SHOW CREATE TABLE `mcp_actor_replays`');
    $assertRestriction = static function () use ($connection, $schema, $table): void {
        expect(Schema::getForeignKeys($table))->toBe([[
            'name' => 'mcp_actor_replays_integration_id_foreign',
            'columns' => ['integration_id'],
            'foreign_schema' => $schema,
            'foreign_table' => 'gateway_integrations',
            'foreign_columns' => ['id'],
            'on_update' => 'no action',
            'on_delete' => 'restrict',
        ]]);

        $connection->beginTransaction();
        try {
            $connection->table($table)->insert([
                'integration_id' => 1,
                'jti' => '47906187-921e-4402-a2c6-02af014805c3',
                'expires_at' => '2026-12-23 12:00:00',
            ]);

            try {
                $connection->table('gateway_integrations')->where('id', 1)->delete();
                throw new RuntimeException('Expected the historical FK to restrict integration deletion.');
            } catch (QueryException $failure) {
                expect($failure->errorInfo[1] ?? null)->toBe(1451);
            }
        } finally {
            $connection->rollBack();
        }
        expect($connection->table($table)->count())->toBe(0);
    };

    $integration = ['id' => 1, 'gateway_project_id' => 'synthetic-retirement-project'];
    $connection->table('gateway_integrations')->insert($integration);
    $assertRetired = static function () use ($connection, $schema, $table, $snapshot, $before, $integration): void {
        expect(Schema::hasTable($table))->toBeFalse()
            ->and($connection->table('information_schema.KEY_COLUMN_USAGE')
                ->where('TABLE_SCHEMA', $schema)->where('TABLE_NAME', $table)
                ->where('REFERENCED_TABLE_NAME', 'gateway_integrations')->count())->toBe(0)
            ->and($snapshot())->toBe($before)
            ->and((array) $connection->table('gateway_integrations')->sole(array_keys($integration)))->toBe($integration);

        $connection->beginTransaction();
        try {
            expect($connection->table('gateway_integrations')->where('id', 1)->delete())->toBe(1);
        } finally {
            $connection->rollBack();
        }
    };

    $migration = require $replayRetirementCandidate;
    try {
        $assertRestriction();
        $migration->up();
        $assertRetired();

        $migration->down();
        expect((array) $connection->selectOne('SHOW CREATE TABLE `mcp_actor_replays`'))->toBe($originalDefinition)
            ->and($connection->table($table)->count())->toBe(0)
            ->and($snapshot())->toBe($before);
        $assertRestriction();

        $migration->up();
        $assertRetired();
    } finally {
        if (! Schema::hasTable($table)) {
            $migration->down();
        }
        $connection->table('gateway_integrations')->where('id', $integration['id'])->delete();
    }

    expect((array) $connection->selectOne('SHOW CREATE TABLE `mcp_actor_replays`'))->toBe($originalDefinition)
        ->and($connection->table($table)->count())->toBe(0)
        ->and($connection->table('gateway_integrations')->count())->toBe(0)
        ->and($snapshot())->toBe($before);
})->skip(! $replayRetirementApproved, 'Requires the exact retirement migration SHA-256 and an approved disposable MySQL lane.');
