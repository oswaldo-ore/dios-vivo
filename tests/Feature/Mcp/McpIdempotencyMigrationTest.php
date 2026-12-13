<?php

declare(strict_types=1);

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$idempotencyCandidate = dirname(__DIR__, 3)
    .'/database/migrations/2026_12_13_000002_create_mcp_idempotency_records_table.php';
$approvedIdempotencyHash = getenv('DV06_01_DDL_APPROVED_SHA256');
$idempotencyRehearsalApproved = is_string($approvedIdempotencyHash)
    && preg_match('/\A[0-9a-f]{64}\z/', $approvedIdempotencyHash) === 1
    && is_file($idempotencyCandidate)
    && hash_equals($approvedIdempotencyHash, hash_file('sha256', $idempotencyCandidate) ?: '');

it('rehearses the exact approved receipt migration on guarded MySQL without touching legacy tables', function () use (
    $idempotencyCandidate,
    $approvedIdempotencyHash,
): void {
    expect(hash_file('sha256', $idempotencyCandidate))->toBe($approvedIdempotencyHash);
    expect(Schema::hasTable('mcp_idempotency_records'))->toBeFalse();
    $database = DB::connection()->getDatabaseName();
    $sqlMode = DB::selectOne('SELECT @@SESSION.sql_mode AS mode')->mode;
    expect($database)->toBe('dios_vivo_testing')
        ->and((bool) preg_match('/\bSTRICT_(?:TRANS|ALL)_TABLES\b/', $sqlMode))->toBeTrue();

    // Existing migration rows are real baseline rows but require no fixture inserts or ID changes.
    $baseline = static function (): array {
        $schema = [];
        foreach (['businesses', 'users', 'books', 'migrations'] as $table) {
            $schema[$table] = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
        }

        return [
            'schema' => $schema,
            'migrations' => DB::table('migrations')->orderBy('id')->get()->map(fn (object $row): array => (array) $row)->all(),
            'legacy_counts' => [DB::table('businesses')->count(), DB::table('users')->count(), DB::table('books')->count()],
        ];
    };
    $before = $baseline();
    expect($before['migrations'])->not->toBeEmpty();

    $migration = require $idempotencyCandidate;
    $table = 'mcp_idempotency_records';
    $assertSchema = static function () use ($database, $table): void {
        $engine = DB::table('information_schema.TABLES')
            ->where('TABLE_SCHEMA', $database)->where('TABLE_NAME', $table)->value('ENGINE');
        $columns = DB::table('information_schema.COLUMNS')
            ->where('TABLE_SCHEMA', $database)->where('TABLE_NAME', $table)
            ->orderBy('ORDINAL_POSITION')
            ->get(['COLUMN_NAME', 'COLUMN_TYPE', 'COLLATION_NAME', 'IS_NULLABLE'])
            ->mapWithKeys(fn (object $column): array => [
                $column->COLUMN_NAME => [$column->COLUMN_TYPE, $column->COLLATION_NAME, $column->IS_NULLABLE],
            ])->all();

        expect($engine)->toBe('InnoDB')->and($columns)->toBe([
            'business_id' => ['bigint unsigned', null, 'NO'],
            'user_id' => ['bigint unsigned', null, 'NO'],
            'tool' => ["enum('register_income','register_expense')", 'ascii_bin', 'NO'],
            'idempotency_key' => ['varbinary(128)', null, 'NO'],
            'payload_hash' => ['char(64)', 'ascii_bin', 'NO'],
            'stored_result' => ['json', null, 'NO'],
        ])->and(Schema::hasIndex($table, ['business_id', 'user_id', 'tool', 'idempotency_key'], 'primary'))->toBeTrue()
            ->and(Schema::getIndexes($table))->toHaveCount(1)
            ->and(Schema::getForeignKeys($table))->toBe([]);
    };

    $result = ['movement_id' => '123', 'balance' => '12.30', 'description' => 'Aporte único'];
    $original = [
        'business_id' => '18446744073709551612',
        'user_id' => '18446744073709551613',
        'tool' => 'register_income',
        'idempotency_key' => 'Case',
        'payload_hash' => hash('sha256', '{"amount":"12.30"}'),
        'stored_result' => json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
    ];
    $assertRejected = static function (array $receipt, int $mysqlCode) use ($table): void {
        try {
            DB::table($table)->insert($receipt);
        } catch (QueryException $failure) {
            expect($failure->errorInfo[1] ?? null)->toBe($mysqlCode);

            return;
        }

        throw new RuntimeException("Expected MySQL error {$mysqlCode}.");
    };

    try {
        $migration->up();
        $assertSchema();
        expect($baseline())->toBe($before);

        DB::table($table)->insert($original);
        $assertRejected(['stored_result' => '{"balance":"999.99"}'] + $original, 1062);
        foreach ([
            ['idempotency_key' => 'case'],
            ['idempotency_key' => 'Case '],
            ['idempotency_key' => str_repeat('k', 128)],
            ['idempotency_key' => 'a'],
            ['tool' => 'register_expense'],
            ['business_id' => '18446744073709551610'],
            ['user_id' => '18446744073709551611'],
        ] as $differentScope) {
            expect(DB::table($table)->insert($differentScope + $original))->toBeTrue();
        }
        $assertRejected(['idempotency_key' => ''] + $original, 3819);
        $assertRejected(['idempotency_key' => str_repeat('k', 129)] + $original, 1406);
        $assertRejected(['idempotency_key' => 'invalid-hash', 'payload_hash' => str_repeat('A', 64)] + $original, 3819);
        $assertRejected(['idempotency_key' => 'short-hash', 'payload_hash' => 'a'] + $original, 3819);
        $assertRejected(['idempotency_key' => 'non-hex-hash', 'payload_hash' => str_repeat('g', 64)] + $original, 3819);

        expect(DB::table($table)->count())->toBe(8);
        $stored = DB::table($table)
            ->whereRaw('business_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$original['business_id']])
            ->whereRaw('user_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$original['user_id']])
            ->where('tool', $original['tool'])
            ->where('idempotency_key', $original['idempotency_key'])
            ->sole();
        $decoded = json_decode($stored->stored_result, true, flags: JSON_THROW_ON_ERROR);
        ksort($decoded);
        ksort($result);
        expect($decoded)->toBe($result)
            ->and($stored->payload_hash)->toBe($original['payload_hash']);

        $migration->down();
        expect(Schema::hasTable($table))->toBeFalse()->and($baseline())->toBe($before);

        $migration->up();
        $assertSchema();
        expect(DB::table($table)->count())->toBe(0)->and($baseline())->toBe($before);
    } finally {
        $migration->down();
    }

    expect(Schema::hasTable($table))->toBeFalse()->and($baseline())->toBe($before);
})->skip(! $idempotencyRehearsalApproved, 'Requires exact candidate SHA-256 in DV06_01_DDL_APPROVED_SHA256 and owner DDL approval.');
