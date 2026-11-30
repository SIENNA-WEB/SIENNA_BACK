<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('variants', function (Blueprint $table) {
            $table->id();
            $table->char('size', 3);
            $table->string('color', 30);
            $table->string('gender', 20)->nullable();
            $table->decimal('price', 10, 2);
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->string('sku', 50)->unique();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE variants ADD CONSTRAINT chk_variants_price CHECK (price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('variants');
    }
};