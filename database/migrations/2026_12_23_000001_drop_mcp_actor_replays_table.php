<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::drop('mcp_actor_replays');
    }

    public function down(): void
    {
        // Restore only the historical schema. Dropped replay rows cannot be recovered.
        $original = require __DIR__.'/2026_12_13_000001_create_mcp_actor_replays_table.php';
        $original->up();
    }
};
