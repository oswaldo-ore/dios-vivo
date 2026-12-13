<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use App\Modules\Gateway\Infrastructure\Repositories\MySqlGatewayActorReplayRepository;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

// Opt in only on an exclusively reserved, migrated dios_vivo_testing database with no application rows.
it('allows only one replay claim across competing MySQL sessions', function (): void {
    $owner = DB::connection('mysql');
    $schema = $owner->getSchemaBuilder();

    expect($owner->transactionLevel())->toBe(0)
        ->and($schema->hasTable('gateway_integrations'))->toBeTrue()
        ->and($schema->hasTable('mcp_actor_replays'))->toBeTrue();

    foreach ($schema->getTableListing($owner->getDatabaseName(), false) as $table) {
        if ($table !== 'migrations' && $owner->table($table)->exists()) {
            $this->fail('Replay contention requires an isolated database with no application rows.');
        }
    }

    // Use the same configuration validated by Tests\TestCase without registering another connection.
    $contender = $this->app->make('db.factory')->make(config('database.connections.mysql'), 'mysql');
    $ownerRepository = new MySqlGatewayActorReplayRepository($owner);
    $contenderRepository = new MySqlGatewayActorReplayRepository($contender);
    $jti = (string) Str::uuid();
    $marker = 'replay-contention-'.$jti;
    $expiresAt = 1_800_000_000;

    try {
        expect($contender->selectOne('SELECT CONNECTION_ID() AS id', [], false)->id)
            ->not->toBe($owner->selectOne('SELECT CONNECTION_ID() AS id', [], false)->id);
        $contender->statement('SET SESSION innodb_lock_wait_timeout = 1');

        $integration = GatewayIntegration::query()->create([
            'project_key' => $marker,
            'admin_bearer' => 'synthetic-replay-contention-bearer',
        ]);
        $id = $integration->getKey();
        $claims = ['integration_id' => $id, 'jti' => $jti];

        try {
            $owner->beginTransaction();
            expect($ownerRepository->claim($id, $jti, $expiresAt))->toBeTrue()
                ->and($contender->table('mcp_actor_replays')->where($claims)->exists())->toBeFalse();

            // The second insert must hit the held lock, not return a duplicate before commit.
            try {
                $contenderRepository->claim($id, $jti, $expiresAt + 1);
                $this->fail('The competing claim did not time out on the uncommitted claim.');
            } catch (QueryException $exception) {
                expect($exception->errorInfo[1] ?? null)->toBe(1205);
            }

            $owner->commit();
            expect($contenderRepository->claim($id, $jti, $expiresAt + 1))->toBeFalse()
                ->and($contender->table('mcp_actor_replays')->where($claims)->count())->toBe(1)
                ->and($contender->table('mcp_actor_replays')->where($claims)->value('expires_at'))
                ->toBe(gmdate('Y-m-d H:i:s', $expiresAt));
        } finally {
            if ($owner->transactionLevel() > 0) {
                $owner->rollBack();
            }

            $owner->table('mcp_actor_replays')->where($claims)->delete();
            $owner->table('gateway_integrations')->where('id', $id)->where('project_key', $marker)->delete();
        }
    } finally {
        $contender->disconnect();
    }
})->skip(getenv('DV04_04_REPLAY_CONCURRENCY') !== '1', 'Requires an exclusive, migrated and empty guarded MySQL database.');
