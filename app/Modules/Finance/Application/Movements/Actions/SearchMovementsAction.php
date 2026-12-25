<?php

declare(strict_types=1);

namespace App\Modules\Finance\Application\Movements\Actions;

use App\Modules\Finance\Application\Movements\DTOs\MovementSearchDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementSearchResultDTO;
use App\Modules\Finance\Domain\Contracts\MovementSearchRepositoryInterface;
use App\Modules\Finance\Domain\Exceptions\InvalidMovementPeriod;
use DateInterval;
use DateTimeImmutable;
use DateTimeZone;

final readonly class SearchMovementsAction
{
    public function __construct(private MovementSearchRepositoryInterface $movements) {}

    public function execute(MovementSearchDTO $input, DateTimeImmutable $now): MovementSearchResultDTO
    {
        // Keep date-only arithmetic in UTC after the caller determines local today.
        $utc = new DateTimeZone('UTC');
        $dateEnd = new DateTimeImmutable($input->filters['date_end'] ?? $now->format('Y-m-d'), $utc);
        $start = $input->filters['date_start'] ?? null;
        $dateStart = $start === null
            ? $dateEnd->sub(new DateInterval('P29D'))
            : new DateTimeImmutable($start, $utc);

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

        return new MovementSearchResultDTO($result['items'], $input->page, $input->per_page, $result['total']);
    }
}
