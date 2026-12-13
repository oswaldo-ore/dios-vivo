<?php

declare(strict_types=1);

use App\Models\User;
use App\Modules\Accounts\Application\GatewayIdentity\Actions\ResolveGatewayFinancialActorAction;
use App\Modules\Accounts\Domain\Contracts\GatewayFinancialActorRepositoryInterface;
use Illuminate\Support\Facades\DB;

it('rejects malformed verified subjects without consulting the actor repository', function (): void {
    $repository = Mockery::mock(GatewayFinancialActorRepositoryInterface::class);
    $repository->shouldNotReceive('findEnabledBySubject');
    $resolve = new ResolveGatewayFinancialActorAction($repository);

    expect($resolve->execute('dios-vivo:user:042'))->toBeNull()
        ->and($resolve->execute('dios-vivo:user:18446744073709551616'))->toBeNull()
        ->and($resolve->execute(42))->toBeNull();
});

it('resolves only the exact enabled and nondeleted User including adjacent unsigned IDs', function (): void {
    $resolve = $this->app->make(ResolveGatewayFinancialActorAction::class);

    // Shadow users only on this guarded MySQL connection. Explicit BIGINT fixtures
    // cannot advance the real users table's AUTO_INCREMENT, even on failure.
    DB::statement('CREATE TEMPORARY TABLE users (
        id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        name VARCHAR(255) NOT NULL,
        is_enabled TINYINT(1) NOT NULL DEFAULT 1,
        deleted_at TIMESTAMP NULL
    ) ENGINE=InnoDB');

    try {
        $firstId = '9223372036854775808';
        $secondId = '9223372036854775809';
        $maxId = '18446744073709551615';
        $signedMaxId = '9223372036854775807';
        DB::table('users')->insert([
            ['id' => $signedMaxId, 'name' => 'Signed maximum actor', 'is_enabled' => true, 'deleted_at' => null],
            ['id' => $firstId, 'name' => 'First actor', 'is_enabled' => true, 'deleted_at' => null],
            ['id' => $secondId, 'name' => 'Second actor', 'is_enabled' => true, 'deleted_at' => null],
            ['id' => $maxId, 'name' => 'Unsigned maximum actor', 'is_enabled' => true, 'deleted_at' => null],
            ['id' => '42', 'name' => 'Disabled actor', 'is_enabled' => false, 'deleted_at' => null],
            ['id' => '43', 'name' => 'Deleted actor', 'is_enabled' => true, 'deleted_at' => '2026-01-01 00:00:00'],
        ]);

        foreach ([
            [$signedMaxId, 'Signed maximum actor'],
            [$firstId, 'First actor'],
            [$secondId, 'Second actor'],
            [$maxId, 'Unsigned maximum actor'],
        ] as [$id, $name]) {
            $actor = $resolve->execute('dios-vivo:user:'.$id);

            expect($actor)->toBeInstanceOf(User::class)
                ->and($actor->gatewayActorId())->toBe($id)
                ->and($actor->name)->toBe($name);
        }

        expect($resolve->execute('dios-vivo:user:42'))->toBeNull()
            ->and($resolve->execute('dios-vivo:user:43'))->toBeNull()
            ->and($resolve->execute('dios-vivo:user:9223372036854775810'))->toBeNull();
    } finally {
        DB::statement('DROP TEMPORARY TABLE users');
    }
});
