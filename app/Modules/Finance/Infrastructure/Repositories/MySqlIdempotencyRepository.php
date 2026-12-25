<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Enums\FinanceOperation;
use App\Modules\Finance\Domain\Exceptions\CategoryCreationRejected;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Illuminate\Database\ConnectionInterface;
use SensitiveParameter;

final readonly class MySqlIdempotencyRepository implements IdempotencyRepositoryInterface
{
    public function __construct(private ConnectionInterface $database) {}

    public function findReceipt(
        string $businessId,
        string $userId,
        FinanceOperation $operation,
        #[SensitiveParameter] string $key,
    ): ?array {
        $row = $this->database->table('mcp_idempotency_records')
            ->whereRaw('business_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$businessId])
            ->whereRaw('user_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$userId])
            ->where('tool', $this->legacyToolName($operation))
            ->where('idempotency_key', $key)
            ->lockForUpdate()
            ->first(['payload_hash', 'stored_result']);
        if ($row === null) {
            return null;
        }

        $data = json_decode($row->stored_result, true, flags: JSON_THROW_ON_ERROR);
        if ($operation === FinanceOperation::RegisterMovements) {
            $ids = $data['movement_ids'] ?? null;
            $balance = $data['balance'] ?? null;
            if (! is_array($ids) || ! array_is_list($ids) || $ids === []
                || ! is_string($balance) || preg_match('/\A-?[0-9]+\.[0-9]{2}\z/', $balance) !== 1) {
                throw MovementWriteRejected::unavailable();
            }
            foreach ($ids as $id) {
                if (! is_string($id) || preg_match('/\A[1-9][0-9]{0,19}\z/', $id) !== 1) {
                    throw MovementWriteRejected::unavailable();
                }
            }

            return ['payload_hash' => $row->payload_hash, 'result' => ['movement_ids' => $ids, 'balance' => $balance]];
        }
        if (! is_array($data) || ! is_string($data['movement_id'] ?? null) || ! is_string($data['date'] ?? null)
            || ! is_int($data['category_id'] ?? null) || ! is_string($data['type'] ?? null)
            || ! is_string($data['amount'] ?? null) || ! is_string($data['balance'] ?? null)) {
            throw MovementWriteRejected::unavailable();
        }
        return [
            'payload_hash' => $row->payload_hash,
            'result' => [
                'movement_id' => $data['movement_id'],
                'date' => $data['date'],
                'category_id' => $data['category_id'],
                'type' => $data['type'],
                'amount' => $data['amount'],
                'balance' => $data['balance'],
            ],
        ];
    }

    public function storeReceipt(
        string $businessId,
        string $userId,
        FinanceOperation $operation,
        #[SensitiveParameter] string $key,
        string $hash,
        array $result,
    ): void {
        if (! $this->database->table('mcp_idempotency_records')->insert([
            'business_id' => $businessId,
            'user_id' => $userId,
            'tool' => $this->legacyToolName($operation),
            'idempotency_key' => $key,
            'payload_hash' => $hash,
            'stored_result' => json_encode($result, JSON_THROW_ON_ERROR),
        ])) {
            throw MovementWriteRejected::unavailable();
        }
    }

    public function findCategoryReceipt(string $userId, #[SensitiveParameter] string $key): ?array
    {
        $row = $this->database->table('category_creation_receipts')
            ->whereRaw('user_id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$userId])
            ->where('idempotency_key', $key)->lockForUpdate()->first(['payload_hash', 'stored_result']);
        if ($row === null) {
            return null;
        }

        $result = json_decode($row->stored_result, true, flags: JSON_THROW_ON_ERROR);
        if (! is_array($result) || ! is_string($result['category_id'] ?? null)
            || ! is_string($result['name'] ?? null) || ! is_string($result['type'] ?? null)) {
            throw new CategoryCreationRejected('category_write_unavailable');
        }

        return ['payload_hash' => $row->payload_hash, 'result' => $result];
    }

    public function storeCategoryReceipt(string $userId, #[SensitiveParameter] string $key, string $hash, array $result): void
    {
        if (! $this->database->table('category_creation_receipts')->insert([
            'user_id' => $userId,
            'idempotency_key' => $key,
            'payload_hash' => $hash,
            'stored_result' => json_encode($result, JSON_THROW_ON_ERROR),
        ])) {
            throw new CategoryCreationRejected('category_write_unavailable');
        }
    }

    private function legacyToolName(FinanceOperation $operation): string
    {
        return match ($operation) {
            FinanceOperation::RegisterIncome => 'register_income',
            FinanceOperation::RegisterExpense => 'register_expense',
            FinanceOperation::RegisterMovements => 'register_movements',
        };
    }
}
