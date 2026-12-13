<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Models\Business;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\BusinessBalanceUnavailable;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use App\Modules\Finance\Domain\ValueObjects\FinancialActor;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Date;
use App\Shared\Infrastructure\Repositories\BaseRepository;
use Illuminate\Database\QueryException;

final class BusinessRepository extends BaseRepository implements BusinessRepositoryInterface
{
    public function __construct(private readonly ConnectionInterface $database) {}

    protected function modelClass(): string
    {
        return Business::class;
    }

    public function getSingleton(FinancialActor $actor): array
    {
        try {
            // The verified actor reads the shared ledger, not a per-user business.
            // Unconstrained DOUBLE can exceed DECIMAL's range: guard before converting, with room
            // for rounding. The CHAR cast keeps the result a string on either money column type.
            $businesses = $this->newQuery()
                ->select('businesses.currency')
                ->selectRaw('CASE WHEN ABS(businesses.saldo_total) < 1e62
                    THEN CAST(CAST(businesses.saldo_total AS DECIMAL(65, 2)) AS CHAR) END AS balance_decimal')
                ->orderBy('businesses.id')
                ->limit(2)
                ->toBase()
                ->get();
        } catch (QueryException) {
            throw BusinessBalanceUnavailable::unavailable();
        }

        if ($businesses->isEmpty()) {
            throw BusinessBalanceUnavailable::uninitialized();
        }

        if ($businesses->count() > 1) {
            throw BusinessBalanceUnavailable::ambiguous();
        }

        $business = $businesses->first();
        if (! is_string($business->balance_decimal)
            || preg_match('/\A-?[0-9]+\.[0-9]{2}\z/', $business->balance_decimal) !== 1
            || ! is_string($business->currency)
            || trim($business->currency) === '') {
            throw BusinessBalanceUnavailable::unavailable();
        }

        return ['balance' => $business->balance_decimal, 'currency' => $business->currency];
    }

    public function lockActiveBusinessIds(int $limit): array
    {
        return $this->database->table('businesses')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->limit($limit)
            ->lockForUpdate()
            ->get(['id'])
            ->map(static fn ($row): string => (string) $row->id)
            ->all();
    }

    public function changeBalance(string $businessId, string $type, MovementAmount $amount): string
    {
        $delta = $type === 'ingreso' ? $amount->decimal : '-'.$amount->decimal;
        $updated = $this->database->update(
            'UPDATE `businesses` SET `saldo_total` = `saldo_total` + CAST(? AS DECIMAL(18, 2)), `updated_at` = ? '
            .'WHERE `id` = CAST(CAST(? AS CHAR) AS UNSIGNED) AND `deleted_at` IS NULL '
            .'AND `saldo_total` + CAST(? AS DECIMAL(18, 2)) BETWEEN -9999999999999999.99 AND 9999999999999999.99',
            [$delta, Date::now(), $businessId, $delta],
        );
        if ($updated !== 1) {
            throw MovementWriteRejected::balanceOutOfRange();
        }

        $balance = $this->database->scalar(
            'SELECT CAST(`saldo_total` AS CHAR) FROM `businesses` WHERE `id` = CAST(CAST(? AS CHAR) AS UNSIGNED)',
            [$businessId],
            false,
        );
        if (! is_string($balance) || preg_match('/\A-?[0-9]+\.[0-9]{2}\z/', $balance) !== 1) {
            throw MovementWriteRejected::unavailable();
        }

        return $balance;
    }
}
