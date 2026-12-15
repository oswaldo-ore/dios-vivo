<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('category_creation_receipts', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('ascii');
            $table->collation('ascii_bin');
            $table->unsignedBigInteger('user_id');
            $table->binary('idempotency_key', 128);
            $table->char('payload_hash', 64);
            $table->json('stored_result');
            $table->primary(['user_id', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('category_creation_receipts');
    }
};
