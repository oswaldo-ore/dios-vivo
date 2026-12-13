<?php

declare(strict_types=1);

use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('guards and rehearses only the approved exact-money ledger conversion', function (): void {
    $path = database_path('migrations/2026_12_13_000003_convert_ledger_money_to_decimal.php');
    expect(is_file($path))->toBeTrue()
        ->and(DB::selectOne('SELECT VERSION() AS version')->version)->toMatch('/^8\./')
        ->and(DB::table('books')->exists())->toBeFalse()
        ->and(DB::table('businesses')->exists())->toBeFalse();

    $migration = require $path;
    $columns = [
        'books' => ['debe', 'haber', 'saldo'],
        'businesses' => ['saldo_total'],
    ];
    $moneyMetadata = static function () use ($columns): array {
        $metadata = [];
        foreach ($columns as $table => $names) {
            foreach (Schema::getColumns($table) as $column) {
                if (in_array($column['name'], $names, true)) {
                    $metadata[$table][$column['name']] = $column;
                }
            }
        }

        return $metadata;
    };
    $otherSchema = static function () use ($columns): array {
        $metadata = [];
        foreach ($columns as $table => $names) {
            $metadata[$table] = [
                array_values(array_filter(Schema::getColumns($table), static fn (array $column): bool => !in_array($column['name'], $names, true))),
                Schema::getIndexes($table),
                Schema::getForeignKeys($table),
            ];
        }

        return $metadata;
    };
    $originalMoney = $moneyMetadata();
    foreach ($columns as $table => $names) {
        foreach ($names as $name) {
            $column = $originalMoney[$table][$name];
            expect($column['type'])->toBe('double')
                ->and($column['nullable'])->toBeFalse()
                ->and(is_numeric($column['default']))->toBeTrue()
                ->and((float) $column['default'])->toBe(0.0);
        }
    }
    $originalSchema = $otherSchema();
    $categoryId = $userId = $businessId = null;
    $bookIds = [];
    $converted = false;

    try {
        $categoryId = DB::table('categories')->insertGetId(['name' => 'Synthetic conversion category']);
        $userId = DB::table('users')->insertGetId([
            'name' => 'Synthetic', 'last_name' => 'Conversion', 'ci' => 'ledger-money-conversion',
            'email' => 'ledger-money-conversion@example.test', 'telephone' => '0000000000',
            'password' => 'unused-synthetic-password',
        ]);
        $businessId = DB::table('businesses')->insertGetId([
            'name' => 'Synthetic conversion business', 'currency' => 'Bs.', 'saldo_total' => '-8.15',
        ]);
        foreach ([
            ['type' => 'ingreso', 'debe' => '0.00', 'haber' => '12.10', 'saldo' => '12.10'],
            ['type' => 'egreso', 'debe' => '20.25', 'haber' => '0.00', 'saldo' => '20.25'],
        ] as $book) {
            $bookIds[] = DB::table('books')->insertGetId([
                'date' => '2026-01-15', 'description' => 'Synthetic conversion movement',
                'category_id' => $categoryId, 'user_id' => $userId, ...$book,
            ]);
        }
        $business = DB::table('businesses')->where('id', $businessId);
        $income = DB::table('books')->where('id', $bookIds[0]);
        $otherData = static fn (): array => [
            (array) DB::table('categories')->find($categoryId),
            (array) DB::table('users')->find($userId),
            Arr::except((array) $business->first(), ['saldo_total']),
            DB::table('books')->whereIn('id', $bookIds)->orderBy('id')->get()
                ->map(static fn (object $book): array => Arr::except((array) $book, ['debe', 'haber', 'saldo']))->all(),
        ];
        $originalData = $otherData();

        $income->update(['debe' => '1.234']);
        $business->update(['saldo_total' => '-10000000000000000']);
        expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'outside the DECIMAL(18,2) range');
        expect($moneyMetadata())->toBe($originalMoney)->and($otherSchema())->toBe($originalSchema);
        $income->update(['debe' => '0.00']);

        // Put the lossy value in the second table to catch any early ALTER on books.
        $business->update(['saldo_total' => '-8.151']);
        expect(fn () => $migration->up())->toThrow(RuntimeException::class, 'without changing stored values');
        expect($moneyMetadata())->toBe($originalMoney)->and($otherSchema())->toBe($originalSchema);
        $business->update(['saldo_total' => '-8.15']);

        $assertAmounts = static function () use ($business, $bookIds): void {
            $books = DB::table('books')->whereIn('id', $bookIds)->orderBy('id');
            $cents = (clone $books)->selectRaw(
                'CAST(debe AS DECIMAL(18,2)) AS debe, CAST(haber AS DECIMAL(18,2)) AS haber, CAST(saldo AS DECIMAL(18,2)) AS saldo',
            )->get()->map(static fn (object $row): array => (array) $row)->all();
            $net = DB::table('books')->whereIn('id', $bookIds)->selectRaw(
                'SUM(CAST(haber AS DECIMAL(18,2)) - CAST(debe AS DECIMAL(18,2))) AS net',
            )->first()->net;
            $balance = (clone $business)->selectRaw('CAST(saldo_total AS DECIMAL(18,2)) AS balance')->first()->balance;

            expect($cents)->toBe([
                ['debe' => '0.00', 'haber' => '12.10', 'saldo' => '12.10'],
                ['debe' => '20.25', 'haber' => '0.00', 'saldo' => '20.25'],
            ])->and($net)->toBe('-8.15')->and($balance)->toBe($net);
        };
        $assertAmounts();

        $migration->up();
        $converted = true;
        $decimalMoney = $moneyMetadata();
        foreach ($originalMoney as $table => $originalColumns) {
            foreach ($originalColumns as $name => $original) {
                $column = $decimalMoney[$table][$name];
                expect($column['type'])->toBe('decimal(18,2)')
                    ->and($column['nullable'])->toBeFalse()
                    ->and($column['comment'])->toBe($original['comment'])
                    ->and(is_numeric($column['default']))->toBeTrue()
                    ->and((float) $column['default'])->toBe(0.0);
            }
        }
        $assertAmounts();
        expect($otherSchema())->toBe($originalSchema)->and($otherData())->toBe($originalData);

        foreach (['1000000000000000.01', '9999999999999999.99'] as $notRepresentable) {
            $business->update(['saldo_total' => $notRepresentable]);
            expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'without losing cents');
            expect($moneyMetadata())->toBe($decimalMoney)
                ->and($business->value('saldo_total'))->toBe($notRepresentable);
        }
        $business->update(['saldo_total' => '-8.15']);

        $migration->down();
        $converted = false;
        $assertAmounts();
        expect($moneyMetadata())->toBe($originalMoney)
            ->and($otherSchema())->toBe($originalSchema)->and($otherData())->toBe($originalData);

        $migration->up();
        $converted = true;
        $assertAmounts();
        expect($moneyMetadata())->toBe($decimalMoney)
            ->and($otherSchema())->toBe($originalSchema)->and($otherData())->toBe($originalData);
    } finally {
        DB::table('books')->whereIn('id', $bookIds)->delete();
        if ($businessId !== null) {
            DB::table('businesses')->where('id', $businessId)->delete();
        }
        if ($userId !== null) {
            DB::table('users')->where('id', $userId)->delete();
        }
        if ($categoryId !== null) {
            DB::table('categories')->where('id', $categoryId)->delete();
        }
        if ($converted) {
            $migration->down();
        }
    }
})->skip(getenv('DV06_02_MONEY_DDL_APPROVED') !== '1', 'Requires explicit approval for this exact DDL on a disposable, guarded MySQL database.');
