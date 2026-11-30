<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('status', 50);
            $table->decimal('amount', 10, 2);
            $table->dateTime('expires_at');
            $table->string('idempotency_key', 100)->unique();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE purchase_attempts ADD CONSTRAINT chk_attempts_amount CHECK (amount >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_attempts');
    }
};