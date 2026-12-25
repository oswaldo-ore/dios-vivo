<?php

declare(strict_types=1);

use Illuminate\Support\Facades\DB;

$movementBatchCandidates = [
    'MCP_DV09_ENUM_APPROVED_SHA256' => '2026_12_21_000001_add_register_movements_to_mcp_idempotency_records.php',
    'MCP_DV09_PRICE_APPROVED_SHA256' => '2026_12_21_000002_convert_movement_detail_price_to_decimal.php',
];
$movementBatchPaths = [];
$movementBatchApproval = getenv('MCP_DV09_EXCLUSIVE_REHEARSAL') === '1';
foreach ($movementBatchCandidates as $variable => $file) {
    $path = dirname(__DIR__, 3).'/database/migrations/'.$file;
    $hash = getenv($variable);
    $movementBatchPaths[$path] = $hash;
    $movementBatchApproval = $movementBatchApproval && is_string($hash)
        && preg_match('/\A[0-9a-f]{64}\z/', $hash) === 1
        && is_file($path) && hash_equals($hash, hash_file('sha256', $path) ?: '');
}

it('rehearses only the approved movement batch storage changes against the empty isolated MySQL baseline', function () use (
    $movementBatchPaths,
): void {
    foreach ($movementBatchPaths as $path => $hash) {
        expect(hash_file('sha256', $path))->toBe($hash);
    }

    // The exclusive flag attests that application and other schema writers are quiesced.
    // No writes until the repository bootstrap and this read-only preflight both pass.
    $db = DB::connection('mysql');
    $database = $db->getDatabaseName();
    $builder = $db->getSchemaBuilder();
    $server = $db->selectOne(
        'SELECT DATABASE() AS schema_name, @@version_comment AS version_comment, '
        .'@@SESSION.sql_mode AS sql_mode, @@SESSION.autocommit AS autocommit, '
        .'@@SESSION.foreign_key_checks AS foreign_key_checks',
    );
    expect($database)->toBe('dios_vivo_testing')->and($server->schema_name)->toBe($database)
        ->and($db->getDriverName())->toBe('mysql')
        ->and($db->getServerVersion())->toMatch('/\A8\.0\.(?:29|[3-9]\d|\d{3,})(?:[-+].*)?\z/')
        ->and($server->version_comment)->toContain('MySQL')
        ->and($server->sql_mode)->toMatch('/\bSTRICT_(?:TRANS|ALL)_TABLES\b/')
        ->and((int) $server->autocommit)->toBe(1)
        ->and((int) $server->foreign_key_checks)->toBe(1)
        ->and($db->transactionLevel())->toBe(0)
        ->and($db->table('information_schema.PROCESSLIST')->where('DB', $database)->count())->toBe(1);

    $receiptTable = 'mcp_idempotency_records';
    $detailTable = 'more_description_books';
    $schema = static function () use ($builder, $db, $database): array {
        $definitions = [];
        foreach ($builder->getTables($database) as $metadata) {
            $table = $metadata['name'];
            // Row counts, allocated size and AUTO_INCREMENT are runtime state, not a definition.
            unset($metadata['size']);
            $metadata['options'] = $db->table('information_schema.TABLES')->where('TABLE_SCHEMA', $database)
                ->where('TABLE_NAME', $table)->sole(['ROW_FORMAT', 'CREATE_OPTIONS']);
            $indexes = array_column($builder->getIndexes($table), null, 'name');
            $foreignKeys = array_column($builder->getForeignKeys($table), null, 'name');
            ksort($indexes);
            ksort($foreignKeys);

            $definitions[$table] = [
                'table' => array_replace($metadata, ['options' => (array) $metadata['options']]),
                'columns' => array_column($builder->getColumns($table), null, 'name'),
                'indexes' => $indexes,
                'index_details' => $db->table('information_schema.STATISTICS')->where('TABLE_SCHEMA', $database)
                    ->where('TABLE_NAME', $table)->orderBy('INDEX_NAME')->orderBy('SEQ_IN_INDEX')
                    ->get(['INDEX_NAME', 'SEQ_IN_INDEX', 'COLUMN_NAME', 'COLLATION', 'SUB_PART', 'INDEX_COMMENT', 'IS_VISIBLE', 'EXPRESSION'])
                    ->map(static fn (object $row): array => (array) $row)->all(),
                'foreign_keys' => $foreignKeys,
                'checks' => $db->table('information_schema.TABLE_CONSTRAINTS as tc')
                    ->join('information_schema.CHECK_CONSTRAINTS as cc', static function ($join): void {
                        $join->on('tc.CONSTRAINT_SCHEMA', '=', 'cc.CONSTRAINT_SCHEMA')
                            ->on('tc.CONSTRAINT_NAME', '=', 'cc.CONSTRAINT_NAME');
                    })
                    ->where('tc.TABLE_SCHEMA', $database)->where('tc.TABLE_NAME', $table)
                    ->where('tc.CONSTRAINT_TYPE', 'CHECK')->orderBy('tc.CONSTRAINT_NAME')
                    ->get(['tc.CONSTRAINT_NAME', 'tc.ENFORCED', 'cc.CHECK_CLAUSE'])
                    ->map(static fn (object $row): array => (array) $row)->all(),
            ];
        }

        return $definitions;
    };
    $baseline = $schema();
    $ledger = static fn (): array => $db->table('migrations')->orderBy('id')->get()
        ->map(static fn (object $row): array => (array) $row)->all();
    $baselineLedger = $ledger();
    $historical = array_map(
        static fn (string $file): string => basename($file, '.php'),
        glob(dirname(__DIR__, 3).'/database/migrations/*.php'),
    );
    $historical = array_values(array_filter($historical, static fn (string $name): bool => $name < '2026_12_21_000001'));
    $applied = array_column($baselineLedger, 'migration');
    sort($historical);
    sort($applied);
    expect($applied)->toBe($historical);
    foreach (array_keys($baseline) as $table) {
        if ($table !== 'migrations') {
            expect($db->table($table)->count())->toBe(0);
        }
    }

    $legacyEnum = "enum('register_income','register_expense')";
    $batchEnum = "enum('register_income','register_expense','register_movements')";
    expect($baseline[$receiptTable]['table']['collation'])->toBe('ascii_bin')
        ->and($baseline[$receiptTable]['indexes']['primary']['columns'])
        ->toBe(['business_id', 'user_id', 'tool', 'idempotency_key'])
        ->and($baseline[$detailTable]['columns']['precio']['type'])->toBe('double')
        ->and($baseline[$detailTable]['columns'])->not->toHaveKey('precio_decimal');
    $toolMetadata = static fn (): object => $db->table('information_schema.COLUMNS')
        ->where('TABLE_SCHEMA', $database)->where('TABLE_NAME', $receiptTable)
        ->where('COLUMN_NAME', 'tool')->sole(['COLUMN_TYPE', 'CHARACTER_SET_NAME', 'COLLATION_NAME', 'IS_NULLABLE']);
    $assertTool = static function (string $enum) use ($toolMetadata): void {
        $tool = $toolMetadata();
        expect($tool->COLUMN_TYPE)->toBe($enum)->and($tool->CHARACTER_SET_NAME)->toBe('ascii')
            ->and($tool->COLLATION_NAME)->toBe('ascii_bin')->and($tool->IS_NULLABLE)->toBe('NO');
    };
    $assertTool($legacyEnum);

    $paths = array_keys($movementBatchPaths);
    $receiptMigration = require $paths[0];
    $priceMigration = require $paths[1];
    $receiptApplied = $priceApplied = false;
    $user = $category = $book = $detail = $overScaleDetail = $exactDetail = null;
    $receipt = ['business_id' => 1101, 'user_id' => 1201, 'idempotency_key' => 'dv09-fixture'];
    $legacyReceipts = static fn (): array => $db->table($receiptTable)->where($receipt)
        ->orderByRaw('`tool` + 0')->get()->map(static fn (object $row): array => (array) $row)->all();

    try {
        foreach (['register_income', 'register_expense'] as $index => $scope) {
            $db->table($receiptTable)->insert($receipt + [
                'tool' => $scope,
                'payload_hash' => str_repeat($index === 0 ? 'a' : 'b', 64),
                'stored_result' => json_encode(['movement_id' => (string) ($index + 1)], JSON_THROW_ON_ERROR),
            ]);
        }
        $legacyRows = $legacyReceipts();
        $user = $db->table('users')->insertGetId([
            'name' => 'Synthetic', 'last_name' => 'Operator', 'ci' => 'dv09-fixture',
            'email' => 'dv09@example.test', 'telephone' => '000', 'password' => 'not-a-real-credential',
        ]);
        $category = $db->table('categories')->insertGetId(['name' => 'Synthetic movement']);
        $book = $db->table('books')->insertGetId([
            'date' => '2026-12-21', 'description' => 'Synthetic movement', 'category_id' => $category, 'user_id' => $user,
        ]);
        $detail = $db->table($detailTable)->insertGetId(['nombre' => 'Legacy web price', 'precio' => 12.345678, 'book_id' => $book]);
        $legacyDetail = (array) $db->table($detailTable)->where('id', $detail)->sole();
        $legacyDecimal = $legacyDetail;
        $legacyDecimal['precio'] = '12.345678';

        $overScaleDetail = $db->table($detailTable)->insertGetId([
            'nombre' => 'Legacy web price with seven fractional digits', 'precio' => '0.1234567', 'book_id' => $book,
        ]);

        foreach (['apply', 'reapply'] as $pass) {
            $receiptMigration->up();
            $receiptApplied = true;
            $priceMigration->up();
            $priceApplied = true;
            $assertTool($batchEnum);
            $forward = $schema();
            $expected = $baseline;
            $expected[$receiptTable]['columns']['tool']['type'] = $batchEnum;
            $expected[$detailTable]['columns']['precio'] = array_replace($baseline[$detailTable]['columns']['precio'], [
                'type_name' => 'decimal', 'type' => 'decimal(30,6)', 'default' => '0.000000',
            ]);
            expect($forward)->toBe($expected)->and($ledger())->toBe($baselineLedger)
                ->and($legacyReceipts())->toBe($legacyRows)
                ->and((array) $db->table($detailTable)->where('id', $detail)->sole())
                ->toBe($legacyDecimal)
                ->and($db->table($detailTable)->where('id', $overScaleDetail)->value('precio'))->toBe('0.123457');

            if ($pass === 'apply') {
                $batch = ['movement_ids' => ['11', '12'], 'balance' => '8.10'];
                $newScope = $receipt + ['tool' => 'register_movements'];
                $db->table($receiptTable)->insert($newScope + [
                    'payload_hash' => str_repeat('c', 64), 'stored_result' => json_encode($batch, JSON_THROW_ON_ERROR),
                ]);
                $exactDetail = $db->table($detailTable)->insertGetId([
                    'nombre' => 'Synthetic exact price', 'precio' => '10000000000000000.01',
                    'book_id' => $book, 'deleted_at' => '2026-12-21 00:00:00',
                ]);
                expect($db->transactionLevel())->toBe(0)
                    ->and(json_decode($db->table($receiptTable)->where($newScope)->value('stored_result'), true, flags: JSON_THROW_ON_ERROR))
                    ->toEqual($batch)
                    ->and($db->table($detailTable)->where('id', $exactDetail)->value('precio'))->toBe('10000000000000000.010000');
                $populated = $schema();
                expect(function () use ($receiptMigration, &$receiptApplied): void {
                    $receiptMigration->down();
                    $receiptApplied = false;
                })->toThrow(
                    RuntimeException::class, 'Cannot remove the register_movements scope while batch receipts exist.',
                );
                expect($schema())->toBe($populated)
                    ->and($db->table($receiptTable)->where($newScope)->count())->toBe(1)
                    ->and($db->table($detailTable)->where('id', $exactDetail)->value('precio'))->toBe('10000000000000000.010000');
                $db->table($receiptTable)->where($newScope)->delete();
                $db->table($detailTable)->where('id', $exactDetail)->delete();
                $exactDetail = null;
            }

            $priceMigration->down();
            $priceApplied = false;
            $receiptMigration->down();
            $receiptApplied = false;
            $assertTool($legacyEnum);
            expect($schema())->toBe($baseline)->and($ledger())->toBe($baselineLedger)
                ->and($legacyReceipts())->toBe($legacyRows)
                ->and((array) $db->table($detailTable)->where('id', $detail)->sole())->toBe($legacyDetail)
                ->and((float) $db->table($detailTable)->where('id', $overScaleDetail)->value('precio'))->toBe(0.123457);
        }
    } finally {
        if ($exactDetail !== null) {
            $db->table($detailTable)->where('id', $exactDetail)->delete();
        }
        if ($overScaleDetail !== null) {
            $db->table($detailTable)->where('id', $overScaleDetail)->delete();
        }
        $db->table($receiptTable)->where($receipt)->delete();
        foreach ([$detailTable => $detail, 'books' => $book, 'categories' => $category, 'users' => $user] as $table => $id) {
            if ($id !== null) {
                $db->table($table)->where('id', $id)->delete();
            }
        }
        if ($priceApplied) {
            $priceMigration->down();
        }
        if ($receiptApplied) {
            $receiptMigration->down();
        }
    }
    expect($schema())->toBe($baseline)->and($ledger())->toBe($baselineLedger);
    foreach (array_keys($baseline) as $table) {
        if ($table !== 'migrations') {
            expect($db->table($table)->count())->toBe(0);
        }
    }
})->skip(! $movementBatchApproval, 'Requires both exact approved migration hashes and the exclusive disposable MySQL rehearsal flag.');
