<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Modules\Finance\Domain\Contracts\MovementSearchRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\InvalidMovementPeriod;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

final readonly class SearchMovementsAction
{
    public function __construct(private MovementSearchRepositoryInterface $movements) {}

    public function execute(MovementSearchDTO $input, DateTimeImmutable $now): array
    {
        $dateEnd = $this->calendarDate($input->filters['date_end'] ?? $now->format('Y-m-d'));
        $start = $input->filters['date_start'] ?? null;
        $dateStart = $start === null
            ? $dateEnd->sub(new DateInterval('P29D'))
            : $this->calendarDate($start);

        if ((int) $dateStart->format('Y') < 1 || $dateStart > $dateEnd || $dateStart->diff($dateEnd)->days >= 366) {
            throw new InvalidMovementPeriod;
        }

        $result = $this->movements->listPage(
            $dateStart->format('Y-m-d'),
            $dateEnd->format('Y-m-d'),
            $input->movementFilters(),
            $input->page,
            $input->per_page,
        );

        return [
            'items' => $result['items'],
            'page' => $input->page,
            'per_page' => $input->per_page,
            'total' => $result['total'],
        ];
    }

    private function calendarDate(string $value): DateTimeImmutable
    {
        if (preg_match('/\A([0-9]{4})-([0-9]{2})-([0-9]{2})\z/', $value, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])) {
            throw new InvalidMovementPeriod;
        }

        // Use UTC for date-only arithmetic after the caller determined local today.
        return DateTimeImmutable::createFromFormat('!Y-m-d', $value, new DateTimeZone('UTC'));
    }
}
