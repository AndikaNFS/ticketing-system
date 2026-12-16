<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class CompletionApprovalPermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();

        // Existing Roles
        $admin = Role::findByName('admin', 'web');

        $admin1 = Role::findByName('admin1', 'web');

        $superadmin = Role::findByName('superadmin', 'web');

        // Create Permissions
        $submitPermission = Permission::findOrCreate(
            'submit completion',
            'web'
        );

        $reviewPermission = Permission::findOrCreate(
            'review completion',
            'web'
        );

        // Admin
        $admin->givePermissionTo($submitPermission);

        // Admin1
        $admin1->givePermissionTo([
            $submitPermission,
            $reviewPermission,
        ]);

        // Superadmin
        $superadmin->givePermissionTo([
            $submitPermission,
            $reviewPermission,
        ]);

        app(PermissionRegistrar::class)
            ->forgetCachedPermissions();
    }
}