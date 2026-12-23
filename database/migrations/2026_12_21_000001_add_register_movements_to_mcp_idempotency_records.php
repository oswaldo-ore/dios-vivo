<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('mcp_idempotency_records', function (Blueprint $table): void {
            $table->enum('tool', ['register_income', 'register_expense', 'register_movements'])
                ->charset('ascii')->collation('ascii_bin')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        // Quiesce writers before rollback: MySQL DDL implicitly commits, so this guard and the schema change are not atomic.
        if (DB::table('mcp_idempotency_records')->useWritePdo()->where('tool', 'register_movements')->exists()) {
            throw new RuntimeException('Cannot remove the register_movements scope while batch receipts exist.');
        }

        Schema::table('mcp_idempotency_records', function (Blueprint $table): void {
            $table->enum('tool', ['register_income', 'register_expense'])
                ->charset('ascii')->collation('ascii_bin')->nullable(false)->change();
        });
    }
};
