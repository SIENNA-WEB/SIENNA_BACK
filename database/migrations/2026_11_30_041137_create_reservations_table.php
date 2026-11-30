<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('variant_id')->constrained()->restrictOnDelete();
            $table->foreignId('purchase_attempt_id')->constrained()->restrictOnDelete();
            $table->integer('quantity');
            $table->decimal('unit_price', 10, 2);
            $table->string('status', 50);
            $table->dateTime('expires_at');
            $table->unique(['variant_id', 'purchase_attempt_id']);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE reservations ADD CONSTRAINT chk_reservations_quantity CHECK (quantity > 0)');
        DB::statement('ALTER TABLE reservations ADD CONSTRAINT chk_reservations_price CHECK (unit_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('reservations');
    }
};