<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Models\Business;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use App\Shared\Infrastructure\Repositories\BaseRepository;
use Brick\Math\BigDecimal;
use Illuminate\Database\QueryException;

final class BusinessRepository extends BaseRepository implements BusinessRepositoryInterface
{
    /** Exact DECIMAL(18,2) rendering: the money string contract of this ledger. */
    private const MONEY_PATTERN = '/\A-?[0-9]+\.[0-9]{2}\z/';

    protected function modelClass(): string
    {
        return Business::class;
    }

    public function getFirst(FinancialActor $actor): array
    {
        try {
            // The verified actor reads the only shared ledger, not a per-user business.
            // Unconstrained DOUBLE can exceed DECIMAL's range: guard before converting, with room
            // for rounding. The CHAR cast keeps the result a string on either money column type.
            $business = $this->newQuery()
                ->select('businesses.currency')
                ->selectRaw('CASE WHEN ABS(businesses.saldo_total) < 1e62
                    THEN CAST(CAST(businesses.saldo_total AS DECIMAL(65, 2)) AS CHAR) END AS balance_decimal')
                ->orderBy('businesses.id')
                ->toBase()
                ->first();
        } catch (QueryException) {
            throw BusinessBalanceUnavailable::unavailable();
        }

        if ($business === null) {
            throw BusinessBalanceUnavailable::uninitialized();
        }

        if (! is_string($business->balance_decimal)
            || preg_match(self::MONEY_PATTERN, $business->balance_decimal) !== 1
            || ! is_string($business->currency)
            || trim($business->currency) === '') {
            throw BusinessBalanceUnavailable::unavailable();
        }

        return ['balance' => $business->balance_decimal, 'currency' => $business->currency];
    }

    public function lockFirst(): ?string
    {
        $id = $this->newQuery()
            ->toBase()
            ->orderBy('id')
            ->lockForUpdate()
            ->value('id');

        return $id === null ? null : (string) $id;
    }

    public function changeBalance(string $businessId, string $type, MovementAmount $amount): string
    {
        $delta = $type === 'ingreso' ? $amount->decimal : '-'.$amount->decimal;

        $updated = $this->newQuery()
            ->whereRaw('businesses.id = CAST(? AS UNSIGNED)', [$businessId])
            ->whereRaw(
                'saldo_total + CAST(? AS DECIMAL(18, 2)) BETWEEN -9999999999999999.99 AND 9999999999999999.99',
                [$delta],
            )
            ->increment('saldo_total', $delta);

        if ($updated !== 1) {
            throw MovementWriteRejected::balanceOutOfRange();
        }

        // CHAR keeps the result a string; the guard above already bound the value.
        $balance = $this->connection()->scalar(
            'SELECT CAST(`saldo_total` AS CHAR) FROM `businesses` WHERE `id` = CAST(CAST(? AS CHAR) AS UNSIGNED)',
            [$businessId],
            false,
        );
        if (! is_string($balance) || preg_match(self::MONEY_PATTERN, $balance) !== 1) {
            throw MovementWriteRejected::unavailable();
        }

        return $balance;
    }

    public function reverseSaldo(string $businessId, string $type, string $saldo): void
    {
        $amount = BigDecimal::of($saldo);
        Business::updateSaldoTotal($businessId, $type === 'egreso' ? $amount : $amount->negated());
    }

    public function applyNetBalance(string $businessId, string $net): void
    {
        Business::updateSaldoTotal($businessId, BigDecimal::of($net));
    }
}
