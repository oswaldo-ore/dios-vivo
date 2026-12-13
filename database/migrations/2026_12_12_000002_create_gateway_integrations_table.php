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
        Schema::create('gateway_integrations', function (Blueprint $table): void {
            $table->engine('InnoDB');
            $table->charset('utf8mb4');
            $table->collation('utf8mb4_unicode_ci');

            $table->unsignedBigInteger('id')->default(1)->primary();
            $table->string('project_key', 255);
            $table->string('provider', 32)->nullable();
            $table->string('gateway_project_id', 255)->nullable();
            $table->string('gateway_account_id', 255)->nullable();
            $table->char('assistant_creation_key', 36)->nullable();
            $table->text('admin_bearer');
            $table->timestamps();
        });

        try {
            // Laravel's Blueprint has no API for a MySQL CHECK constraint.
            DB::statement(
                'ALTER TABLE `gateway_integrations` '
                .'ADD CONSTRAINT `gateway_integrations_singleton_check` CHECK (`id` = 1) ENFORCED',
            );
        } catch (Throwable $exception) {
            // MySQL does not roll back DDL. Do not leave the new table without the singleton constraint.
            Schema::drop('gateway_integrations');

            throw $exception;
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('gateway_integrations');
    }
};
