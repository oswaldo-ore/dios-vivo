<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mcp_actor_replays', function (Blueprint $table): void {
            $table->engine('InnoDB');
            // Treat different hex casing as the same UUID for replay detection.
            $table->charset('ascii');
            $table->collation('ascii_general_ci');

            // An integration cannot be deleted while it still has replay claims.
            $table->foreignId('integration_id')->constrained('gateway_integrations')->restrictOnDelete();
            $table->uuid('jti');
            $table->dateTime('expires_at', 0)->comment('UTC assertion expiry');

            $table->primary(['integration_id', 'jti']);
            $table->index('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_actor_replays');
    }
};
