<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Cliente',
                'email' => 'cliente@example.com',
                'role' => 'customer',
            ],
            [
                'name' => 'Empleado',
                'email' => 'empleado@example.com',
                'role' => 'employee',
            ],
            [
                'name' => 'Administrador',
                'email' => 'admin@example.com',
                'role' => 'admin',
            ],
        ];

        foreach ($users as $data) {
            $role = Role::where('name', $data['role'])->firstOrFail();

            $user = User::firstOrNew([
                'email' => $data['email'],
            ]);

            $user->fill([
                'name' => $data['name'],
                'last_name' => 'Prueba',
                'password' => 'SiennaTest123!',
            ]);

            $user->role()->associate($role);
            $user->active = true;
            $user->email_verified_at = now();
            $user->save();
        }
    }
}