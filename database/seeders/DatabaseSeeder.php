<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException(
                'Los datos de prueba solo pueden generarse en local o testing.'
            );
        }

        $this->call([
            RoleSeeder::class,
            UserSeeder::class,
            CategorySeeder::class,
            TagSeeder::class,
            ProductSeeder::class,
            VariantSeeder::class,
            InventorySeeder::class,
            DemoCatalogSeeder::class,
            ProductImageSeeder::class,
        ]);
    }
}