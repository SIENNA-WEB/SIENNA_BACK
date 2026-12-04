<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('order_ref')->nullable()->unique();
            $table->char('currency', 3)->default('MXN');
        });

        DB::table('orders')
            ->whereNull('order_ref')
            ->orderBy('id')
            ->chunkById(100, function ($orders) {
                foreach ($orders as $order) {
                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'order_ref' => (string) Str::uuid(),
                        ]);
                }
            });

        Schema::table('orders', function (Blueprint $table) {
            $table->uuid('order_ref')->nullable(false)->change();
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropUnique(['order_ref']);
            $table->dropColumn(['order_ref', 'currency']);
        });
    }
};