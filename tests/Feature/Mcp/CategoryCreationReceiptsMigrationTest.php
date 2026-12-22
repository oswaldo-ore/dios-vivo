<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Categories\Actions\CreateCategoryAction;
use App\Modules\Finance\Application\Categories\DTOs\CreateCategoryDTO;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use Illuminate\Database\Connection;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$categoryReceiptsCandidate = dirname(__DIR__, 3)
    .'/database/migrations/2026_12_14_000001_create_category_creation_receipts_table.php';
$approvedCategoryReceiptsHash = getenv('MCP03_CATEGORY_RECEIPTS_APPROVED_SHA256');
$categoryReceiptsRehearsalApproved = is_string($approvedCategoryReceiptsHash)
    && preg_match('/\A[0-9a-f]{64}\z/', $approvedCategoryReceiptsHash) === 1
    && is_file($categoryReceiptsCandidate)
    && hash_equals($approvedCategoryReceiptsHash, hash_file('sha256', $categoryReceiptsCandidate) ?: '');

it('rehearses the approved category receipt migration in the empty isolated MySQL baseline', function () use (
    $categoryReceiptsCandidate,
    $approvedCategoryReceiptsHash,
): void {
    $table = 'category_creation_receipts';
    expect(hash_file('sha256', $categoryReceiptsCandidate))->toBe($approvedCategoryReceiptsHash)
        ->and(Schema::hasTable($table))->toBeFalse();

    $connection = DB::connection('mysql');
    $server = $connection->selectOne('SELECT DATABASE() AS schema_name, VERSION() AS version, @@SESSION.sql_mode AS sql_mode');
    expect($server->schema_name)->toBe('dios_vivo_testing')
        ->and($server->version)->toStartWith('8.')
        ->and($server->sql_mode)->toMatch('/\bSTRICT_(?:TRANS|ALL)_TABLES\b/')
        ->and($connection->transactionLevel())->toBe(0);

    $baseline = static function () use ($connection, $server, $table): array {
        $schema = [];
        $counts = [];
        foreach (['businesses', 'categories', 'users', 'books', 'mcp_idempotency_records', 'migrations'] as $legacyTable) {
            $ddl = (array) $connection->selectOne("SHOW CREATE TABLE `{$legacyTable}`");
            // MySQL can advance AUTO_INCREMENT on rolled-back fixture inserts; resetting it requires unrelated DDL.
            $schema[$legacyTable] = preg_replace('/ AUTO_INCREMENT=\d+\b/', '', $ddl['Create Table']);
            if ($legacyTable !== 'migrations') {
                $counts[$legacyTable] = $connection->table($legacyTable)->count();
            }
        }

        return [
            'tables' => $connection->table('information_schema.TABLES')
                ->where('TABLE_SCHEMA', $server->schema_name)->where('TABLE_NAME', '!=', $table)
                ->orderBy('TABLE_NAME')->pluck('TABLE_NAME')->all(),
            'schema' => $schema,
            'counts' => $counts,
            'ledger' => $connection->table('migrations')->orderBy('id')->get()->map(
                static fn (object $row): array => (array) $row,
            )->all(),
        ];
    };
    $before = $baseline();
    expect($before['ledger'])->toHaveCount(27)
        ->and(array_column($before['ledger'], 'migration'))->not->toContain(basename($categoryReceiptsCandidate, '.php'))
        ->and(array_values($before['counts']))->toBe([0, 0, 0, 0, 0]);

    $assertSchema = static function () use ($connection, $server, $table): void {
        $metadata = $connection->table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $server->schema_name)->where('TABLE_NAME', $table)
            ->sole(['ENGINE', 'TABLE_COLLATION']);
        $columns = $connection->table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', $server->schema_name)->where('TABLE_NAME', $table)->orderBy('ORDINAL_POSITION')
            ->get(['COLUMN_NAME', 'COLUMN_TYPE', 'COLLATION_NAME', 'IS_NULLABLE'])
            ->mapWithKeys(static fn (object $column): array => [
                $column->COLUMN_NAME => [$column->COLUMN_TYPE, $column->COLLATION_NAME, $column->IS_NULLABLE],
            ])->all();

        expect($metadata->ENGINE)->toBe('InnoDB')
            ->and($metadata->TABLE_COLLATION)->toBe('ascii_bin')
            ->and($columns)->toBe([
                'user_id' => ['bigint unsigned', null, 'NO'],
                'idempotency_key' => ['varbinary(128)', null, 'NO'],
                'payload_hash' => ['char(64)', 'ascii_bin', 'NO'],
                'stored_result' => ['json', null, 'NO'],
            ])
            ->and(Schema::hasIndex($table, ['user_id', 'idempotency_key'], 'primary'))->toBeTrue()
            ->and(Schema::getIndexes($table))->toHaveCount(1)
            ->and(Schema::getForeignKeys($table))->toBe([]);
    };

    $migration = require $categoryReceiptsCandidate;
    $ownsTable = false;
    try {
        $migration->up();
        $ownsTable = true;
        $assertSchema();
        expect($baseline())->toBe($before);

        $result = ['category_id' => '123', 'name' => 'Alimentación', 'type' => 'egreso'];
        $receipt = [
            'user_id' => '18446744073709551615',
            'idempotency_key' => 'Case',
            'payload_hash' => str_repeat('a', 64),
            'stored_result' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        ];
        $receipts = $connection->table($table);
        foreach ([[], ['idempotency_key' => 'case'], ['user_id' => '18446744073709551614'],
            ['idempotency_key' => str_repeat('k', 128)]] as $overrides) {
            expect($receipts->insert($overrides + $receipt))->toBeTrue();
        }
        foreach ([
            [[], 1062],
            [['idempotency_key' => str_repeat('k', 129)], 1406],
            [['idempotency_key' => 'invalid-json', 'stored_result' => '{'], 3140],
        ] as [$overrides, $error]) {
            try {
                $receipts->insert($overrides + $receipt);
                throw new RuntimeException("Expected MySQL error {$error}.");
            } catch (QueryException $failure) {
                expect($failure->errorInfo[1] ?? null)->toBe($error);
            }
        }
        $stored = (clone $receipts)
            ->whereRaw('user_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$receipt['user_id']])
            ->where('idempotency_key', $receipt['idempotency_key'])->sole();
        $decoded = json_decode($stored->stored_result, true, flags: JSON_THROW_ON_ERROR);
        ksort($decoded);
        ksort($result);
        expect($decoded)->toBe($result)
            ->and($stored->payload_hash)->toBe($receipt['payload_hash'])
            ->and($receipts->count())->toBe(4);

        $migration->down();
        expect(Schema::hasTable($table))->toBeFalse()->and($baseline())->toBe($before);
        $ownsTable = false;

        $migration->up();
        $ownsTable = true;
        $assertSchema();
        expect($connection->table($table)->count())->toBe(0);
        assertCategoryReceiptFailureRollsBackCreation($connection);
        expect($connection->table($table)->count())->toBe(0)->and($baseline())->toBe($before);
    } finally {
        if ($ownsTable) {
            $migration->down();
        }
    }

    expect(Schema::hasTable($table))->toBeFalse()->and($baseline())->toBe($before);
})->skip(! $categoryReceiptsRehearsalApproved, 'Requires the exact SHA-256 in MCP03_CATEGORY_RECEIPTS_APPROVED_SHA256 and an approved disposable MySQL lane.');

function assertCategoryReceiptFailureRollsBackCreation(Connection $connection): void
{
    $actor = new FinancialActor('42');
    $name = 'Synthetic category rollback';
    $key = 'ddl-rehearsal:rollback';
    $armed = true;
    $injected = false;
    $lateChild = null;
    $action = app(CreateCategoryAction::class);
    $connection->beginTransaction();
    try {
        $connection->table('businesses')->insert(['saldo_total' => '12.00']);
        $connection->table('categories')->insert(['id' => 2, 'name' => 'Egreso', 'is_enabled' => true]);
        $connection->beforeExecuting(static function (string $query) use (
            $connection, $actor, $name, $key, &$armed, &$injected, &$lateChild,
        ): void {
            if (! $armed || ! str_starts_with(strtolower($query), 'insert into `category_creation_receipts`')) {
                return;
            }
            $armed = false;
            $lateChild = $connection->table('categories')->where('category_id', 2)->where('name', $name)->sole();

            // Occupy the exact key after the action's lookup so its real INSERT fails with MySQL 1062.
            $injected = $connection->table('category_creation_receipts')->insert([
                'user_id' => $actor->userId,
                'idempotency_key' => $key,
                'payload_hash' => str_repeat('a', 64),
                'stored_result' => '{}',
            ]);
        });

        try {
            $action->execute(new CreateCategoryDTO($actor, $name, 'egreso', $key));
            throw new RuntimeException('Expected the category receipt insert to fail.');
        } catch (QueryException $failure) {
            expect($failure->errorInfo[1] ?? null)->toBe(1062)
                ->and(strtolower($failure->getSql()))->toStartWith('insert into `category_creation_receipts`');
        }

        expect($injected)->toBeTrue()
            ->and($lateChild?->name)->toBe($name)
            ->and($connection->transactionLevel())->toBe(1)
            ->and($connection->table('categories')->pluck('name')->all())->toBe(['Egreso'])
            ->and($connection->table('category_creation_receipts')->count())->toBe(0)
            ->and($connection->table('books')->count())->toBe(0)
            ->and($connection->table('businesses')->sole()->saldo_total)->toBe('12.00');
    } finally {
        $armed = false;
        $connection->rollBack(0);
    }
}
