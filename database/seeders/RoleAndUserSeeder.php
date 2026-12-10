<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;

class RoleAndUserSeeder extends Seeder
{
    public function run(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $roles = [
            'Superadmin',
            'Principal',
            'Vice Principal',
            'Reception Coordinator',
            'Class Coordinator',
            'Teacher'
        ];

        foreach ($roles as $role) {
            Role::create(['name' => $role]);
        }

        $superAdmin = User::create([
            'name' => 'Muhammad Salman Zubair',
            'email' => 'admin@mszerp.com',
            'password' => Hash::make('password'), 
        ]);

        $superAdmin->assignRole('Superadmin');
    }
}