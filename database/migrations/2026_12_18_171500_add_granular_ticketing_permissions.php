<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        $ticketPermissions = [
            'create-ticket',
            'manage-ticket',
            'assign-ticket',
            'manage-ticket-routing',
        ];

        $unitHeadBaselinePermissions = [
            'view-presence',
            'manage-presence',
            'manage-overtime',
            'view-holiday',
            'view-settings',
            'view-inventory',
            ...$ticketPermissions,
        ];

        foreach (array_unique($unitHeadBaselinePermissions) as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Additive only (givePermissionTo, never syncPermissions) so existing production grants stay untouched.
        $roleGrants = [
            'super-admin' => $ticketPermissions,
            'unit-head' => $unitHeadBaselinePermissions,
            'staff' => ['create-ticket', 'manage-ticket'],
            'student-staff' => ['create-ticket', 'manage-ticket'],
        ];

        foreach ($roleGrants as $roleName => $permissions) {
            $role = Role::firstOrCreate(['name' => $roleName, 'guard_name' => 'web']);
            $role->givePermissionTo($permissions);
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        Permission::whereIn('name', [
            'create-ticket',
            'manage-ticket',
            'manage-ticket-routing',
        ])->where('guard_name', 'web')->delete();

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
