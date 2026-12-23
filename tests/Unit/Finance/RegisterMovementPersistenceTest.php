<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Movements\Actions\RegisterMovementAction;
use App\Modules\Finance\Application\Movements\DTOs\MovementDTO;
use App\Modules\Finance\Application\Movements\DTOs\MovementDetailDTO;
use App\Modules\Finance\Application\Movements\DTOs\RegisterMovementDTO;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Domain\Enums\MovementType;
use App\Modules\Finance\Infrastructure\Repositories\BookRepository;
use Illuminate\Database\ConnectionInterface;

it('requires an open transaction on the actual book repository connection', function (): void {
    $database = Mockery::mock(ConnectionInterface::class);
    $database->shouldReceive('transactionLevel')->once()->andReturn(0);
    $action = new RegisterMovementAction(new BookRepository($database));
    $dto = new RegisterMovementDTO('42', new MovementDTO(MovementType::Income, '2026-12-20', 7, '1.20', 'memo'));

    expect(fn () => $action->execute($dto))->toThrow(LogicException::class, 'Movement writes require an open ledger transaction.');
});

it('lets the transaction owner proceed without changing its transaction level', function (): void {
    $database = Mockery::mock(ConnectionInterface::class);
    $database->shouldReceive('transactionLevel')->once()->andReturn(1);

    expect((new BookRepository($database))->assertMovementTransaction())->toBeNull();
});

it('writes one movement and its details without owning a transaction or a balance update', function (): void {
    $repository = Mockery::mock(BookRepositoryInterface::class);
    $repository->shouldReceive('assertMovementTransaction')->once()->ordered();
    $repository->shouldReceive('insertBatchMovement')->once()
        ->with('42', 'egreso', '2026-12-20', 7, '1.20', '0', '1.20', 'memo')
        ->ordered()->andReturn('18446744073709551615');
    $repository->shouldReceive('insertMovementDetails')->once()
        ->with('18446744073709551615', [['nombre' => 'detail', 'precio' => '0.10']])->ordered();
    $dto = new RegisterMovementDTO('42', new MovementDTO(
        MovementType::Expense, '2026-12-20', 7, '1.20', 'memo', [new MovementDetailDTO('detail', '0.10')],
    ));

    expect((new RegisterMovementAction($repository))->execute($dto))->toBe('18446744073709551615');
});
