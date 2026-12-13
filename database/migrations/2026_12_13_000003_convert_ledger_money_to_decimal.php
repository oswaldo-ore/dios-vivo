<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const MONEY_COLUMNS = [
        'books' => [
            'debe' => null,
            'haber' => null,
            'saldo' => 'saldo de la categoria',
        ],
        'businesses' => [
            'saldo_total' => 'saldo total de la empresa',
        ],
    ];

    public function up(): void
    {
        // The greatest DOUBLE below 1e16 fits DECIMAL(18,2). Check both tables
        // before casting any value, so the round-trip probe cannot overflow.
        if ($this->hasInvalidValue(static fn (string $column): string => "ABS($column) >= 1e16")) {
            throw new RuntimeException('Ledger money contains values outside the DECIMAL(18,2) range.');
        }

        if ($this->hasInvalidValue(static fn (string $column): string =>
            "$column <> CAST(CAST($column AS DECIMAL(18,2)) AS DOUBLE)")) {
            throw new RuntimeException('Ledger money cannot be converted to DECIMAL(18,2) without changing stored values.');
        }

        $this->changeMoneyColumns(toDecimal: true);
    }

    public function down(): void
    {
        // The wider comparison type accommodates a DOUBLE rounded up to 1e16,
        // letting us reject it without overflowing or clamping the probe.
        if ($this->hasInvalidValue(static fn (string $column): string =>
            "$column <> CAST(CAST($column AS DOUBLE) AS DECIMAL(19,2))")) {
            throw new RuntimeException('Ledger money cannot be restored to DOUBLE without losing cents.');
        }

        $this->changeMoneyColumns(toDecimal: false);
    }

    private function hasInvalidValue(Closure $predicate): bool
    {
        foreach (self::MONEY_COLUMNS as $table => $columns) {
            if (DB::table($table)->useWritePdo()->where(function (Builder $query) use ($columns, $predicate): void {
                foreach (array_keys($columns) as $column) {
                    $query->orWhereRaw($predicate("`$column`"));
                }
            })->exists()) {
                return true;
            }
        }

        return false;
    }

    private function changeMoneyColumns(bool $toDecimal): void
    {
        // MySQL ALTER TABLE is not transactional; deployment must quiesce writers
        // across preflight, both table changes and reconciliation.
        foreach (self::MONEY_COLUMNS as $table => $columns) {
            Schema::table($table, static function (Blueprint $blueprint) use ($toDecimal, $columns): void {
                foreach ($columns as $name => $comment) {
                    $column = $toDecimal ? $blueprint->decimal($name, 18, 2) : $blueprint->double($name);
                    $column->nullable(false)->default(0)->change();

                    if ($comment !== null) {
                        $column->comment($comment);
                    }
                }
            });
        }
    }
};
