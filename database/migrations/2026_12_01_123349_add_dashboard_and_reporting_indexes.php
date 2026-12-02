<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('rentals', function (Blueprint $table): void {
            $table->index(['start_at', 'status']);
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['paid_at', 'type', 'method']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex(['paid_at', 'type', 'method']);
        });

        Schema::table('rentals', function (Blueprint $table): void {
            $table->dropIndex(['start_at', 'status']);
        });
    }
};
