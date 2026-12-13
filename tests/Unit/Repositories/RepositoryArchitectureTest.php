<?php

declare(strict_types=1);

use App\Modules\Finance\Application\Categories\Actions\SearchCategoriesAction;
use App\Modules\Finance\Application\Movements\Actions\SearchMovementsAction;
use App\Modules\Finance\Domain\Contracts\CategorySearchRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\MovementSearchRepositoryInterface;
use App\Modules\Finance\Infrastructure\Repositories\CategorySearchRepository;
use App\Modules\Finance\Infrastructure\Repositories\MovementSearchRepository;
use App\Providers\AppServiceProvider;
use App\Shared\Infrastructure\Repositories\BaseRepository;
use App\Shared\Infrastructure\Repositories\BaseSearchRepository;
use Illuminate\Container\Container;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActorRepositoryInterface;
use App\Modules\Accounts\Infrastructure\Repositories\GatewayFinancialActorRepository;
use App\Modules\Finance\Domain\Contracts\BusinessRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\CategoryRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\IdempotencyRepositoryInterface;
use App\Modules\Finance\Domain\Contracts\BusinessLedgerTransactionInterface;
use App\Modules\Finance\Domain\Contracts\BookRepositoryInterface;
use App\Modules\Finance\Infrastructure\Repositories\BusinessRepository;
use App\Modules\Finance\Infrastructure\Repositories\CategoryRepository;
use App\Modules\Finance\Infrastructure\Repositories\BookRepository;
use App\Modules\Finance\Infrastructure\Repositories\MySqlIdempotencyRepository;
use App\Modules\Finance\Infrastructure\Repositories\MySqlBusinessLedgerTransaction;
use App\Modules\Gateway\Domain\Contracts\GatewayActorReplayRepositoryInterface;
use App\Modules\Gateway\Domain\Contracts\GatewayIntegrationRepositoryInterface;
use App\Modules\Gateway\Infrastructure\Repositories\GatewayIntegrationRepository;
use App\Modules\Gateway\Infrastructure\Repositories\MySqlGatewayActorReplayRepository;

arch('Finance application does not depend on persistence or presentation')
    ->expect('App\Modules\Finance\Application')
    ->not->toUse([
        'App\Models',
        'App\Modules\Finance\Infrastructure',
        'App\Modules\Finance\Presentation',
        'App\Modules\Gateway',
        'App\Mcp',
        'Laravel\Mcp',
        'App\Http',
        'Illuminate\Http',
        'Illuminate\Support\Facades\DB',
        'App\Shared\Infrastructure',
        'Illuminate\Database',
        'App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor',
    ]);

arch('Finance domain and the shared repository bases have no outward dependencies')
    ->expect('App\Modules\Finance\Domain')
    ->not->toUse([
        'App\Models',
        'App\Modules\Finance\Application',
        'App\Modules\Finance\Infrastructure',
        'App\Modules\Finance\Presentation',
        'App\Modules\Gateway',
        'App\Mcp',
        'Laravel\Mcp',
        'App\Http',
        'Illuminate\Http',
        'App\Modules\Accounts\Domain\Contracts\GatewayFinancialActor',
        'App\Shared\Infrastructure',
        'Illuminate',
    ]);

arch('shared repository infrastructure is independent of modules')
    ->expect('App\Shared\Infrastructure\Repositories')
    ->not->toUse(['App\Modules', 'App\Models', 'App\Mcp']);

it('binds both search interfaces and resolves their Actions through the application provider', function (): void {
    $container = new Container;
    (new AppServiceProvider($container))->register();

    expect($container->make(CategorySearchRepositoryInterface::class))->toBeInstanceOf(CategorySearchRepository::class)
        ->and($container->make(MovementSearchRepositoryInterface::class))->toBeInstanceOf(MovementSearchRepository::class)
        ->and($container->make(SearchCategoriesAction::class))->toBeInstanceOf(SearchCategoriesAction::class)
        ->and($container->make(SearchMovementsAction::class))->toBeInstanceOf(SearchMovementsAction::class)
        ->and(is_subclass_of(CategorySearchRepository::class, BaseSearchRepository::class))->toBeTrue()
        ->and(is_subclass_of(MovementSearchRepository::class, BaseSearchRepository::class))->toBeTrue()
        ->and(is_subclass_of(BaseSearchRepository::class, BaseRepository::class))->toBeTrue();
});

it('binds fixed-purpose repository interfaces to resolvable implementations', function (): void {
    $container = new Container;
    (new AppServiceProvider($container))->register();
    $connection = Mockery::mock(\Illuminate\Database\ConnectionInterface::class);
    $container->instance(\Illuminate\Database\ConnectionInterface::class, $connection);

    expect($container->make(GatewayFinancialActorRepositoryInterface::class))->toBeInstanceOf(GatewayFinancialActorRepository::class)
        ->and($container->make(BusinessRepositoryInterface::class))->toBeInstanceOf(BusinessRepository::class)
        ->and($container->make(BookRepositoryInterface::class))->toBeInstanceOf(BookRepository::class)
        ->and($container->make(CategoryRepositoryInterface::class))->toBeInstanceOf(CategoryRepository::class)
        ->and($container->make(IdempotencyRepositoryInterface::class))->toBeInstanceOf(MySqlIdempotencyRepository::class)
        ->and($container->make(BusinessLedgerTransactionInterface::class))->toBeInstanceOf(MySqlBusinessLedgerTransaction::class)
        ->and($container->make(GatewayActorReplayRepositoryInterface::class))->toBeInstanceOf(MySqlGatewayActorReplayRepository::class)
        ->and($container->make(GatewayIntegrationRepositoryInterface::class))->toBeInstanceOf(GatewayIntegrationRepository::class);
});
