<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use App\Modules\Finance\Domain\ValueObjects\MovementAmount;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Support\Facades\Date;
use SensitiveParameter;

final readonly class BookRepository implements BookRepositoryInterface
{
    public function __construct(private ConnectionInterface $database) {}

    public function insertMovement(
        string $userId,
        string $type,
        string $date,
        int $categoryId,
        MovementAmount $amount,
        #[SensitiveParameter] string $description,
    ): string {
        $now = Date::now();
        $income = $type === 'ingreso';
        $inserted = $this->database->table('books')->insert([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'date' => $date,
            'type' => $type,
            'description' => $description,
            'debe' => $income ? '0.00' : $amount->decimal,
            'haber' => $income ? $amount->decimal : '0.00',
            'saldo' => $amount->decimal,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (! $inserted) {
            throw MovementWriteRejected::unavailable();
        }

        // Avoid Laravel's insertGetId integer cast for an unsigned BIGINT ledger ID.
        $id = $this->database->scalar('SELECT CAST(LAST_INSERT_ID() AS CHAR)', [], false);
        if (! is_string($id) || preg_match('/\A[1-9][0-9]{0,19}\z/', $id) !== 1) {
            throw MovementWriteRejected::unavailable();
        }

        return $id;
    }

}
