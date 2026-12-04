<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->text('shopify_cart_gid')->nullable();
            $table->text('checkout_url')->nullable();
            $table->dateTime('checkout_expires_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'shopify_cart_gid',
                'checkout_url',
                'checkout_expires_at',
            ]);
        });
    }
};