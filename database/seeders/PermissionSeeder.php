<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;

class PermissionSeeder extends Seeder
{
    public function run(): void
    {
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $permissions = [
            'view admin panel',
            'view staff', 'create staff', 'edit staff', 'delete staff', 'manage permissions',
            'view classes', 'manage classes', 'view subjects', 'manage subjects',
            'view students', 'create students', 'edit students', 'delete students',
            'view fee', 'collect fee', 'generate fee bills', 'manage fee discounts', 'approve fee credits',
            'view attendance', 'mark attendance', 'edit attendance', 'manage attendance',
            'view exams', 'manage exams', 'enter marks', 'generate results',
            'manage settings',
            'send sms', 'send emails', 'view notices',
            'manage communication', 'send communication sms', 'publish communication notices',
            'manage admissions', 'view inquiries', 'manage inquiries'
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }
    }
}
