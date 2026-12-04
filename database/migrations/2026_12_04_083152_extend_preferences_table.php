<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('preferences', function (Blueprint $table) {
            $table->json('preferred_sizes')->nullable();
            $table->json('preferred_colors')->nullable();
            $table->json('preferred_categories')->nullable();
            $table->json('preferred_styles')->nullable();
            $table->json('preferred_occasions')->nullable();
            $table->decimal('min_budget', 10, 2)->nullable();
            $table->decimal('max_budget', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('preferences', function (Blueprint $table) {
            $table->dropColumn([
                'preferred_sizes',
                'preferred_colors',
                'preferred_categories',
                'preferred_styles',
                'preferred_occasions',
                'min_budget',
                'max_budget',
            ]);
        });
    }
};