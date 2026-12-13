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
        Schema::create('mcp_idempotency_records', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('ascii');
            $table->collation('ascii_bin');

            // Receipts must not restrict or cascade existing business/user deletions.
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('user_id');
            $table->enum('tool', ['register_income', 'register_expense']);
            $table->binary('idempotency_key', 128);
            $table->char('payload_hash', 64);
            $table->json('stored_result');

            $table->primary(['business_id', 'user_id', 'tool', 'idempotency_key']);
        });

        try {
            DB::statement(
                'ALTER TABLE `mcp_idempotency_records` '
                .'ADD CONSTRAINT `mcp_idempotency_key_length` '
                .'CHECK (OCTET_LENGTH(`idempotency_key`) BETWEEN 1 AND 128) ENFORCED, '
                .'ADD CONSTRAINT `mcp_idempotency_payload_hash` '
                .'CHECK (OCTET_LENGTH(`payload_hash`) = 64 AND UNHEX(`payload_hash`) IS NOT NULL '
                .'AND `payload_hash` = LOWER(`payload_hash`)) ENFORCED',
            );
        } catch (Throwable $failure) {
            // MySQL DDL commits independently; do not leave a partially configured receipt table.
            Schema::drop('mcp_idempotency_records');

            throw $failure;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('mcp_idempotency_records');
    }
};
