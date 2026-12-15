<?php

declare(strict_types=1);

namespace App\Modules\Finance\Infrastructure\Repositories;

use App\Models\Book;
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

    public function lockAndDelete(string $id): ?array
    {
        if (preg_match('/\A[1-9][0-9]{0,19}\z/', $id) !== 1) {
            return null;
        }

        $book = Book::query()
            ->whereRaw('books.id = CAST(CAST(? AS CHAR) AS UNSIGNED)', [$id])
            ->lockForUpdate()
            ->first();

        if ($book === null || (string) $book->getRawOriginal('id') !== $id) {
            return null;
        }

        $type = (string) $book->type;
        $saldo = (string) $book->getRawOriginal('saldo');
        $book->delete();

        return ['type' => $type, 'saldo' => $saldo];
    }

    public function insertBatchMovement(
        string $userId,
        string $type,
        string $date,
        int $categoryId,
        string $debe,
        string $haber,
        string $saldo,
        #[SensitiveParameter] string $description,
    ): string {
        $now = Date::now();
        $inserted = $this->database->table('books')->insert([
            'user_id' => $userId,
            'category_id' => $categoryId,
            'date' => $date,
            'type' => $type,
            'description' => $description,
            'debe' => $debe,
            'haber' => $haber,
            'saldo' => $saldo,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        if (! $inserted) {
            throw MovementWriteRejected::unavailable();
        }

        $id = $this->database->scalar('SELECT CAST(LAST_INSERT_ID() AS CHAR)', [], false);
        if (! is_string($id) || preg_match('/\A[1-9][0-9]{0,19}\z/', $id) !== 1) {
            throw MovementWriteRejected::unavailable();
        }

        return $id;
    }

    public function insertMovementDetails(string $movementId, array $details): void
    {
        if ($details === []) {
            return;
        }

        $now = Date::now();
        $rows = [];
        foreach ($details as $detail) {
            $rows[] = [
                'nombre' => $detail['nombre'],
                'precio' => $detail['precio'],
                'book_id' => $movementId,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        if (! $this->database->table('more_description_books')->insert($rows)) {
            throw MovementWriteRejected::unavailable();
        }
    }

}
