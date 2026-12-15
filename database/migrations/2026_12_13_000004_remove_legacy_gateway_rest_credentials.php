<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('gateway_integrations', function (Blueprint $table): void {
            $table->dropColumn(['project_key', 'admin_bearer']);
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Legacy Gateway REST credentials were removed and cannot be restored.');
    }
};
