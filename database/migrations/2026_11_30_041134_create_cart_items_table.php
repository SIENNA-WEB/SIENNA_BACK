<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cart_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('cart_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->primary(['variant_id', 'cart_id']);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE cart_items ADD CONSTRAINT chk_cart_items_quantity CHECK (quantity > 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('cart_items');
    }
};