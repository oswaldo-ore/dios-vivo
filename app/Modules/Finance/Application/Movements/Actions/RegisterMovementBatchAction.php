<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementBatchDTO;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\MovementWriteRejected;
use Brick\Math\BigDecimal;
use Brick\Math\Exception\NumberFormatException;
use Brick\Math\Exception\RoundingNecessaryException;
use Brick\Math\NumberSyntax;
use InvalidArgumentException;

final readonly class RegisterMovementBatchAction
{
    public function __construct(
        private BookRepositoryInterface $movements,
        private BusinessRepositoryInterface $businesses,
    ) {}

    public function execute(RegisterMovementBatchDTO $dto, string $actor): string
    {
        $userId = $this->validateActor($actor);
        $entries = $this->parse($dto->books);

        return $this->businesses->run(function () use ($entries, $userId): string {
            $businessId = $this->businesses->lockFirst();
            $net = BigDecimal::zero();

            foreach ($entries as $entry) {
                $movementId = $this->movements->insertBatchMovement(
                    $userId,
                    $entry['type'],
                    $entry['date'],
                    $entry['category_id'],
                    $entry['debe'],
                    $entry['haber'],
                    $entry['saldo'],
                    $entry['description'],
                );
                $this->movements->insertMovementDetails($movementId, $entry['details']);

                $net = $entry['type'] === 'ingreso'
                    ? $net->plus($entry['amount'])
                    : $net->minus($entry['amount']);
            }

            $net = (string) $net->toScale(2);

            if ($businessId !== null) {
                $this->businesses->applyNetBalance($businessId, $net);
            }

            return $net;
        });
    }

    /**
     * @return list<array{
     *     type: string,
     *     date: string,
     *     category_id: int,
     *     debe: string,
     *     haber: string,
     *     saldo: string,
     *     description: string,
     *     amount: BigDecimal,
     *     details: list<array{nombre: string, precio: string}>
     * }>
     */
    private function parse(string $books): array
    {
        $decoded = json_decode($books, flags: JSON_BIGINT_AS_STRING | JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            throw new InvalidArgumentException('Monto inválido.');
        }

        $entries = [];
        foreach ($decoded as $data) {
            if (! is_object($data)) {
                throw new InvalidArgumentException('Monto inválido.');
            }

            $type = $data->type ?? null;
            if ($type !== 'ingreso' && $type !== 'egreso') {
                throw new InvalidArgumentException('Tipo inválido.');
            }

            $amount = $this->ledgerAmount($data->amount ?? null);
            $debe = $type === 'egreso' ? (string) $amount : '0';
            $haber = $type === 'ingreso' ? (string) $amount : '0';

            $date = $data->date ?? null;
            $categoryId = $data->category_id ?? null;
            $description = $data->description ?? null;
            if (! is_string($date) || ! is_int($categoryId) && ! is_string($categoryId)
                || ! is_string($description)) {
                throw new InvalidArgumentException('Monto inválido.');
            }

            $entries[] = [
                'type' => $type,
                'date' => $date,
                'category_id' => (int) $categoryId,
                'debe' => $debe,
                'haber' => $haber,
                'saldo' => (string) $amount,
                'description' => $description,
                'amount' => $amount,
                'details' => $this->details($data->more_description ?? []),
            ];
        }

        return $entries;
    }

    /**
     * @return list<array{nombre: string, precio: string}>
     */
    private function details(mixed $raw): array
    {
        $decoded = json_decode(json_encode($raw, JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            return [];
        }

        $details = [];
        foreach ($decoded as $detail) {
            if (! is_array($detail)) {
                throw new InvalidArgumentException('Monto inválido.');
            }
            $details[] = [
                'nombre' => (string) ($detail['name'] ?? ''),
                'precio' => (string) ($detail['price'] ?? '0'),
            ];
        }

        return $details;
    }

    private function ledgerAmount(mixed $value): BigDecimal
    {
        if (is_float($value)) {
            // At this magnitude a decoded numeric token may already have lost cents.
            if (! is_finite($value) || abs($value) >= 70_368_744_177_664) {
                throw new InvalidArgumentException('Envíe el monto como texto decimal para conservar los centavos.');
            }
            $value = json_encode($value, JSON_THROW_ON_ERROR);
        }

        if (! is_int($value) && ! is_string($value)) {
            throw new InvalidArgumentException('Monto inválido.');
        }

        try {
            $amount = BigDecimal::parse(trim((string) $value), NumberSyntax::SCIENTIFIC, 100)->toScale(2);
        } catch (NumberFormatException|RoundingNecessaryException) {
            throw new InvalidArgumentException('Monto inválido: use un valor exacto en centavos.');
        }

        if ($amount->abs()->isGreaterThan('9999999999999999.99')) {
            throw new InvalidArgumentException('El monto excede el rango permitido.');
        }

        return $amount;
    }

    private function validateActor(string $actor): string
    {
        if (preg_match('/\A[1-9][0-9]{0,19}\z/', $actor) !== 1
            || (strlen($actor) === 20 && strcmp($actor, '18446744073709551615') > 0)) {
            throw MovementWriteRejected::actorRequired();
        }

        return $actor;
    }
}
