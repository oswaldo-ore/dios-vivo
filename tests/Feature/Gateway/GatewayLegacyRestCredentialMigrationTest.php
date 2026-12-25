<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

it('removes only legacy REST credentials while retaining assistant, PAT and replay rows', function (): void {
    $connection = DB::connection('mysql');
    expect(getenv('DV04_04_DDL_APPROVED'))->toBe('1')
        ->and($connection->getDatabaseName())->toBe('dios_vivo_testing')
        ->and($connection->transactionLevel())->toBe(0)
        ->and(GatewayIntegration::query()->count())->toBe(0)
        ->and(DB::table('personal_access_tokens')->count())->toBe(0)
        ->and(DB::table('mcp_actor_replays')->count())->toBe(0);

    $migration = require database_path('migrations/2026_12_13_000004_remove_legacy_gateway_rest_credentials.php');
    $integrationId = null;
    $tokenId = null;
    $jti = (string) Str::uuid();
    $assistantCreationKey = (string) Str::uuid();
    $legacyColumnsAdded = false;

    try {
        // Simulate the schema immediately before this forward migration.
        $legacyColumnsAdded = true;
        Schema::table('gateway_integrations', function (Blueprint $table): void {
            $table->string('project_key', 255);
            $table->text('admin_bearer');
        });
        DB::table('gateway_integrations')->insert([
            'id' => 1,
            'project_key' => 'legacy-project',
            'admin_bearer' => Crypt::encryptString('synthetic-legacy-bearer'),
            'provider' => 'evolution',
            'gateway_project_id' => 'preserved-project',
            'gateway_account_id' => 'preserved-account',
            'assistant_creation_key' => $assistantCreationKey,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $integration = GatewayIntegration::query()->findOrFail(1);
        $integrationId = $integration->getKey();
        $token = $integration->createToken('migration-preservation', [
            GatewayIntegration::MCP_DISCOVER,
            GatewayIntegration::MCP_CALL,
        ]);
        $tokenId = $token->accessToken->getKey();
        DB::table('mcp_actor_replays')->insert([
            'integration_id' => $integrationId,
            'jti' => $jti,
            'expires_at' => now()->addMinute()->utc()->format('Y-m-d H:i:s'),
        ]);

        $migration->up();
        $legacyColumnsAdded = false;

        expect(Schema::hasColumn('gateway_integrations', 'project_key'))->toBeFalse()
            ->and(Schema::hasColumn('gateway_integrations', 'admin_bearer'))->toBeFalse()
            ->and(GatewayIntegration::query()->findOrFail($integrationId)->only([
                'provider', 'gateway_project_id', 'gateway_account_id', 'assistant_creation_key',
            ]))->toMatchArray([
                'provider' => 'evolution',
                'gateway_project_id' => 'preserved-project',
                'gateway_account_id' => 'preserved-account',
                'assistant_creation_key' => $assistantCreationKey,
            ])
            ->and(DB::table('personal_access_tokens')->where('id', $tokenId)
                ->where('tokenable_type', GatewayIntegration::class)->where('tokenable_id', $integrationId)->exists())->toBeTrue()
            ->and(DB::table('mcp_actor_replays')->where('integration_id', $integrationId)->where('jti', $jti)->exists())->toBeTrue()
            ->and(fn () => GatewayIntegration::query()->findOrFail($integrationId)->delete())
                ->toThrow(Illuminate\Database\QueryException::class);
    } finally {
        if ($integrationId !== null) {
            DB::table('mcp_actor_replays')->where('integration_id', $integrationId)->delete();
            DB::table('personal_access_tokens')->where('id', $tokenId)->delete();
            DB::table('gateway_integrations')->where('id', $integrationId)->delete();
        }
        if ($legacyColumnsAdded) {
            $migration->up();
        }
    }
})->skip(
    getenv('DV04_04_DDL_APPROVED') !== '1',
    'Requires the explicitly approved exclusive dios_vivo_testing database.',
);
