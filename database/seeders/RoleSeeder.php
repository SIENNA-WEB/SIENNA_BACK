<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        $roles = [
            [
                'name' => 'customer',
                'description' => 'Cliente',
                'permissions' => '[]',
            ],
            [
                'name' => 'employee',
                'description' => 'Personal de tienda',
                'permissions' => '[]',
            ],
            [
                'name' => 'admin',
                'description' => 'Administrador',
                'permissions' => '[]',
            ],
        ];

        foreach ($roles as $role) {
            Role::updateOrCreate(
                ['name' => $role['name']],
                $role
            );
        }
    }
}