<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->decimal('total', 10, 2);
            $table->string('status', 50);
            $table->foreignId('purchase_attempt_id')->unique()->constrained()->restrictOnDelete();
            $table->dateTime('ordered_at')->useCurrent();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE orders ADD CONSTRAINT chk_orders_total CHECK (total >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};