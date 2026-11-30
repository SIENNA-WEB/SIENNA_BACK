<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('preferences', function (Blueprint $table) {
            $table->id();
            $table->char('preferred_size', 3)->nullable();
            $table->string('preferred_color', 30)->nullable();
            $table->string('preferred_category', 50)->nullable();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->timestamps();
        });


    }

    public function down(): void
    {
        Schema::dropIfExists('preferences');
    }
};