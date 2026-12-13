<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Gateway\Infrastructure\Models\GatewayIntegration;
use Illuminate\Database\Seeder;
use RuntimeException;

class GatewayIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        if (GatewayIntegration::query()->whereKey(1)->exists()) {
            return;
        }

        $variables = [
            'project_key' => 'GATEWAY_PROJECT_KEY',
            'admin_bearer' => 'GATEWAY_ADMIN_BEARER',
        ];

        $attributes = [];
        $missing = [];
        foreach ($variables as $field => $variable) {
            $value = config("gateway.initial_integration.$field");
            if (!is_string($value) || trim($value) === '') {
                $missing[] = $variable;

                continue;
            }

            $attributes[$field] = trim($value);
        }

        if ($missing !== []) {
            throw new RuntimeException(
                'Missing Gateway integration configuration: '.implode(', ', $missing),
            );
        }

        GatewayIntegration::query()->firstOrCreate(['id' => 1], $attributes);
    }
}
