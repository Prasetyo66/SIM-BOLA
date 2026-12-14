<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        $permissions = [
            'court.view', 'court.create', 'court.edit', 'court.delete',
            'booking.view', 'booking.create', 'booking.edit', 'booking.delete',
            'rbac.manage', 'user.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission]);
        }

        $superAdminRole = Role::firstOrCreate(['name' => 'super_admin']);
        $superAdminRole->givePermissionTo(Permission::all());

        $staffRole = Role::firstOrCreate(['name' => 'staff']);
        $staffRole->givePermissionTo([
            'court.view', 'court.edit',
            'booking.view', 'booking.create', 'booking.edit',
        ]);

        $customerRole = Role::firstOrCreate(['name' => 'customer']);
        $customerRole->givePermissionTo([
            'court.view', 'booking.view', 'booking.create',
        ]);

        // Reset cache permission Spatie sebelum assign role
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        $adminUser = User::firstOrCreate(
            ['email' => 'admin@test.local'],
            [
                'name' => 'Admin Test',
                'password' => bcrypt('password123'),
            ]
        );
        $adminUser->syncRoles([$superAdminRole]);

        $staffUser = User::firstOrCreate(
            ['email' => 'staff@test.local'],
            [
                'name' => 'Staff Test',
                'password' => bcrypt('password123'),
            ]
        );
        $staffUser->syncRoles([$staffRole]);

        $customerUser = User::firstOrCreate(
            ['email' => 'customer@test.local'],
            [
                'name' => 'Customer Test',
                'password' => bcrypt('password123'),
            ]
        );
        $customerUser->syncRoles([$customerRole]);
    }
}