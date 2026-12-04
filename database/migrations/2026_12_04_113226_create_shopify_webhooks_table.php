<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('shopify_webhooks', function (Blueprint $table) {
            $table->id();

            $table->string('webhook_id', 100)->unique();
            $table->string('event_id', 100)->nullable()->unique();
            $table->string('shop', 150);
            $table->string('topic', 100);

            $table->string('shopify_order_id', 150)->nullable();
            $table->uuid('order_ref')->nullable()->index();

            $table->text('payload');

            $table->string('status', 30)->default('pending')->index();

            $table->text('error')->nullable();
            $table->dateTime('processed_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('shopify_webhooks');
    }
};