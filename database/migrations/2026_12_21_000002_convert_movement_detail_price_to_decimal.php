<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('more_description_books', function (Blueprint $table): void {
            $table->decimal('precio', 30, 6)->nullable(false)->default(0)->change();
        });
    }

    public function down(): void
    {
        Schema::table('more_description_books', function (Blueprint $table): void {
            $table->double('precio')->nullable(false)->default(0)->change();
        });
    }
};
