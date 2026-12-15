<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\Seeder;

class GatewayIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        GatewayIntegration::query()->firstOrCreate(['id' => 1]);
    }
}
