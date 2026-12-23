<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Reports\Actions;

use App\Modules\Finance\Application\Reports\DTOs\YearlyMovementTotalsDTO;

final readonly class ShowYearlyMovementReportAction
{
    /**
     * @param list<array{haber_saldo: int|float|string, debe_saldo: int|float|string, total_saldo: int|float|string}> $rows
     * @param array{total_haber: int|float|string, total_debe: int|float|string, total_saldo: int|float|string}|null $close
     */
    public function execute(array $rows, ?array $close): YearlyMovementTotalsDTO
    {
        $totalIngreso = $close['total_haber'] ?? 0;
        $totalEgreso = $close['total_debe'] ?? 0;
        $saldoAnual = $close['total_saldo'] ?? 0;

        foreach ($rows as $row) {
            $totalIngreso += $row['haber_saldo'];
            $totalEgreso += $row['debe_saldo'];
            $saldoAnual += $row['total_saldo'];
        }

        return new YearlyMovementTotalsDTO($totalIngreso, $totalEgreso, $saldoAnual);
    }
}
