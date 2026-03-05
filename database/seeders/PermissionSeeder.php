<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class PermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Reset cached roles and permissions
        app()['cache']->forget('spatie.permission.cache');

        // Create permissions
        $permissions = [
            // Post permissions
            'view posts',
            'create posts',
            'edit posts',
            'delete posts',
            'edit any posts',
            'delete any posts',

            // User permissions
            'view users',
            'create users',
            'edit users',
            'delete users',
            'edit any users',
            'delete any users',

            // Role permissions
            'manage roles',
            'manage permissions',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
        }

        // Create roles
        $adminRole = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $editorRole = Role::firstOrCreate(['name' => 'editor', 'guard_name' => 'web']);
        $authorRole = Role::firstOrCreate(['name' => 'author', 'guard_name' => 'web']);
        $userRole = Role::firstOrCreate(['name' => 'user', 'guard_name' => 'web']);

        // Assign permissions to roles
        $adminRole->syncPermissions($permissions);

        $editorRole->syncPermissions([
            'view posts',
            'create posts',
            'edit posts',
            'delete posts',
            'edit any posts',
            'delete any posts',
            'view users',
        ]);

        $authorRole->syncPermissions([
            'view posts',
            'create posts',
            'edit posts',
            'delete posts',
        ]);

        $userRole->syncPermissions([
            'view posts',
        ]);
    }
}
