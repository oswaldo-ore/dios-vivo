<?php

declare(strict_types=1);

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

const WPO_GATEWAY_INTEGRATION_MIGRATION = __DIR__.'/../../../database/migrations/2026_12_12_000002_create_gateway_integrations_table.php';

it('applies, rolls back and reapplies the definitive Gateway singleton without changing unrelated storage', function () {
    // Use the guarded, previously migrated baseline; RefreshDatabase would apply the candidate implicitly.
    expect(DB::selectOne('SELECT VERSION() AS version')->version)->toMatch('/^8\./');
    expect(Schema::hasTable('categories'))->toBeTrue();
    expect(Schema::hasTable('gateway_integrations'))->toBeFalse();

    $migration = require WPO_GATEWAY_INTEGRATION_MIGRATION;
    $configuration = [
        'project_key' => 'synthetic-project',
        'admin_bearer' => 'synthetic-gateway-admin-bearer',
    ];
    $rawConfiguration = [
        ...$configuration,
        'admin_bearer' => Crypt::encryptString($configuration['admin_bearer']),
    ];
    $baselineId = DB::table('categories')->insertGetId(['name' => 'DV01-01 synthetic baseline category']);
    $categories = DB::table('categories')->where('id', $baselineId);
    $created = false;

    try {
        $baselineDdl = (array) DB::selectOne('SHOW CREATE TABLE `categories`');
        $baselineRow = $categories->first();
        expect($baselineRow)->not->toBeNull();

        $assertBaselinePreserved = function () use ($baselineDdl, $baselineRow, $categories): void {
            expect((array) DB::selectOne('SHOW CREATE TABLE `categories`'))->toBe($baselineDdl);
            expect($categories->first())->toEqual($baselineRow);
        };

        $migration->up();
        $created = true;
        $assertBaselinePreserved();
        expect(Schema::hasColumn('gateway_integrations', 'provider'))->toBeTrue()
            ->and(Schema::hasColumn('gateway_integrations', 'evolution_server_id'))->toBeFalse();

        $table = DB::table('gateway_integrations');
        expect($table->count())->toBe(0);
        expect(fn () => $table->insert([...$rawConfiguration, 'id' => 2]))
            ->toThrow(QueryException::class, 'gateway_integrations_singleton_check');

        $table->insert($rawConfiguration);
        $initial = GatewayIntegration::query()->findOrFail(1);
        expect($initial->provider)->toBeNull();
        expect($initial->gateway_project_id)->toBeNull();
        expect($initial->gateway_account_id)->toBeNull();
        expect($initial->assistant_creation_key)->toBeNull();
        expect(fn () => $table->insert($rawConfiguration))
            ->toThrow(QueryException::class, 'Duplicate entry');
        $table->where('id', 1)->delete();

        $identifiers = [
            'gateway_project_id' => 'synthetic-opaque-project-id',
            'gateway_account_id' => (string) Str::uuid(),
            'assistant_creation_key' => (string) Str::uuid(),
        ];
        $integration = GatewayIntegration::query()
            ->create([...$configuration, ...$identifiers, 'provider' => 'evolution'])
            ->refresh();
        $storedBearer = DB::table('gateway_integrations')->where('id', 1)->value('admin_bearer');

        expect($integration->getKey())->toBe(1);
        expect($integration->provider)->toBe('evolution');
        expect($integration->only(array_keys($identifiers)))->toBe($identifiers);
        expect($storedBearer)->toBeString()->not->toContain($configuration['admin_bearer']);
        expect(Crypt::decryptString($storedBearer))->toBe($configuration['admin_bearer']);
        expect($integration->admin_bearer)->toBe($configuration['admin_bearer']);
        expect($integration->toArray())->not->toHaveKey('admin_bearer');
        expect($integration->toJson())
            ->not->toContain('admin_bearer')
            ->not->toContain($configuration['admin_bearer']);

        $migration->down();
        $created = false;
        expect(Schema::hasTable('gateway_integrations'))->toBeFalse();
        $assertBaselinePreserved();

        $migration->up();
        $created = true;
        expect(DB::table('gateway_integrations')->count())->toBe(0);
        expect(Schema::hasColumn('gateway_integrations', 'provider'))->toBeTrue()
            ->and(Schema::hasColumn('gateway_integrations', 'evolution_server_id'))->toBeFalse();
        $assertBaselinePreserved();
    } finally {
        try {
            if ($created) {
                $migration->down();
            }
        } finally {
            $categories->delete();
        }
    }
})->skip(
    getenv('WPO_02_APPROVED_DDL_SHA256') !== hash_file('sha256', WPO_GATEWAY_INTEGRATION_MIGRATION),
    'Requires explicit approval for this migration hash and a disposable MySQL database.',
);
