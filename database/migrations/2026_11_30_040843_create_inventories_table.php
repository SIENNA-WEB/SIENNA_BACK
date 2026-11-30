<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventories', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained()->restrictOnDelete();
            $table->primary('variant_id');
            $table->integer('stock');
            $table->integer('reserved');
            $table->timestamps();
        });

        DB::statement('ALTER TABLE inventories ADD CONSTRAINT chk_inventories_stock CHECK (stock >= 0)');
        DB::statement('ALTER TABLE inventories ADD CONSTRAINT chk_inventories_reserved CHECK (reserved >= 0 AND reserved <= stock)');
    }

    public function down(): void
    {
        Schema::dropIfExists('inventories');
    }
};