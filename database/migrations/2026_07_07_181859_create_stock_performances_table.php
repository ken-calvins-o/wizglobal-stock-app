<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * A precomputed read-model: one row per stock summarising its performance
 * over the imported period. Rebuilt atomically whenever prices are imported,
 * so the dashboard reads a small, indexed table instead of re-aggregating the
 * raw prices on every request.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_performances', function (Blueprint $table) {
            $table->id();
            $table->string('stock')->unique();
            $table->decimal('first_price', 12, 2);
            $table->decimal('last_price', 12, 2);
            $table->decimal('absolute_change', 12, 2);
            $table->decimal('percentage_gain', 10, 2);
            $table->timestamps();

            // The dashboard sorts and filters on the gain by default.
            $table->index('percentage_gain');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_performances');
    }
};
