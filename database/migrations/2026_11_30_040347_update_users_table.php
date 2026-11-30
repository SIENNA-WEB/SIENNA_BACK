<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('name', 35)->change();

            $table->string('last_name', 30)->after('name');

            $table->string('second_last_name', 35)
                ->nullable()
                ->after('last_name');

            $table->string('email', 50)->change();

            $table->string('phone', 10)
                ->nullable()
                ->after('email');

            $table->foreignId('role_id')
                ->after('phone')
                ->constrained('roles')
                ->restrictOnDelete();

            $table->boolean('active')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['role_id']);

            $table->dropColumn([
                'last_name',
                'second_last_name',
                'phone',
                'role_id',
                'active'
            ]);

            $table->string('name', 255)->change();
            $table->string('email', 255)->change();
        });
    }
};
