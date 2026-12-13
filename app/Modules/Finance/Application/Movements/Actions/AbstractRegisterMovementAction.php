<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Domain\Contracts\BusinessLedgerTransactionInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use SensitiveParameter;

/** @phpstan-import-type MovementResult from IdempotencyRepositoryInterface */
abstract readonly class AbstractRegisterMovementAction
{
    public function __construct(
        protected BusinessLedgerTransactionInterface $transaction,
        protected BookRepositoryInterface $movements,
        protected BusinessRepositoryInterface $businesses,
        protected CategoryRepositoryInterface $categories,
        protected IdempotencyRepositoryInterface $idempotency,
    ) {}

    protected function validateActor(string $actor): string
    {
        if (preg_match('/\A[1-9][0-9]{0,19}\z/', $actor) !== 1
            || (strlen($actor) === 20 && strcmp($actor, '18446744073709551615') > 0)) {
            throw MovementWriteRejected::actorRequired();
        }

        return $actor;
    }

    protected function payloadHash(
        string $amount,
        int $categoryId,
        string $date,
        #[SensitiveParameter] string $description,
    ): string {
        // This fingerprint binds the normalized DTO values.
        return hash('sha256', json_encode([
            'amount' => $amount,
            'category_id' => $categoryId,
            'date' => $date,
            'description' => $description,
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_LINE_TERMINATORS));
    }

    /**
     * @param array{payload_hash: string, result: MovementResult} $existing
     * @return MovementResult
     */
    protected function replayOrReject(array $existing, string $hash): array
    {
        if (! hash_equals($existing['payload_hash'], $hash)) {
            throw MovementWriteRejected::idempotencyConflict();
        }

        return $existing['result'];
    }
}
