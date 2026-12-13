<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use App\Modules\Gateway\Infrastructure\Repositories\MySqlGatewayActorReplayRepository;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

it('rehearses the replay migration and preserves its integration while rejecting duplicate claims', function (): void {
    expect(Schema::hasTable('gateway_integrations'))->toBeTrue()
        ->and(Schema::hasTable('mcp_actor_replays'))->toBeFalse()
        ->and(GatewayIntegration::query()->count())->toBe(0);

    $migration = require database_path('migrations/2026_12_13_000001_create_mcp_actor_replays_table.php');
    $integration = GatewayIntegration::query()->create([
        'project_key' => 'synthetic-project',
        'admin_bearer' => 'synthetic-admin-bearer',
    ]);
    $replays = new MySqlGatewayActorReplayRepository(DB::connection());
    $uuid = '9a41a89b-590b-46d0-951c-633d3aea8271';
    $expiry = 1_800_000_000;

    try {
        $migration->up();

        expect(DB::table('mcp_actor_replays')->count())->toBe(0)
            ->and($replays->claim(1, $uuid, $expiry))->toBeTrue()
            ->and($replays->claim(1, strtoupper($uuid), $expiry + 1))->toBeFalse();

        $row = DB::table('mcp_actor_replays')->first();
        expect($row->jti)->toBe($uuid)
            ->and($row->expires_at)->toBe(gmdate('Y-m-d H:i:s', $expiry));

        expect(fn () => $replays->claim(2, $uuid, $expiry))
            ->toThrow(QueryException::class);
        expect(fn () => $integration->delete())->toThrow(QueryException::class);

        $migration->down();
        expect(Schema::hasTable('mcp_actor_replays'))->toBeFalse()
            ->and($integration->fresh()->project_key)->toBe('synthetic-project');

        $migration->up();
        expect(DB::table('mcp_actor_replays')->count())->toBe(0)
            ->and($replays->claim(1, $uuid, $expiry))->toBeTrue()
            ->and($integration->fresh()->admin_bearer)->toBe('synthetic-admin-bearer');
    } finally {
        try {
            $migration->down();
        } finally {
            $integration->delete();
        }
    }
})->skip(getenv('DV04_04_DDL_APPROVED') !== '1', 'Requires explicit approval to rehearse the replay-table DDL.');
