<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Exception;

class RoleController extends Controller
{
    /**
     * Assign a role to a user
     */
    public function assignRole(Request $request, User $user)
    {
        try {
            $validated = $request->validate([
                'role' => 'required|string|exists:roles,name',
            ]);

            if ($user->hasRole($validated['role'])) {
                return response()->json([
                    'message' => 'User already has this role',
                    'error' => 'role_already_assigned',
                ], 409);
            }

            $user->assignRole($validated['role']);

            Log::info('Role assigned to user', [
                'user_id' => $user->id,
                'role' => $validated['role'],
                'assigned_by' => $request->user()->id,
            ]);

            return response()->json([
                'message' => 'Role assigned successfully',
                'user' => $user->load('roles'),
            ], 200);
        } catch (Exception $e) {
            Log::error('Assign role error', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'An error occurred while assigning role',
                'error' => 'assign_role_failed',
            ], 500);
        }
    }

    /**
     * Remove a role from a user
     */
    public function removeRole(Request $request, User $user, $role)
    {
        try {
            if (!$user->hasRole($role)) {
                return response()->json([
                    'message' => 'User does not have this role',
                    'error' => 'role_not_assigned',
                ], 404);
            }

            $user->removeRole($role);

            Log::info('Role removed from user', [
                'user_id' => $user->id,
                'role' => $role,
                'removed_by' => $request->user()->id,
            ]);

            return response()->json([
                'message' => 'Role removed successfully',
                'user' => $user->load('roles'),
            ], 200);
        } catch (Exception $e) {
            Log::error('Remove role error', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
                'role' => $role,
            ]);

            return response()->json([
                'message' => 'An error occurred while removing role',
                'error' => 'remove_role_failed',
            ], 500);
        }
    }

    /**
     * Assign a permission to a user
     */
    public function assignPermission(Request $request, User $user)
    {
        try {
            $validated = $request->validate([
                'permission' => 'required|string|exists:permissions,name',
            ]);

            if ($user->hasPermissionTo($validated['permission'])) {
                return response()->json([
                    'message' => 'User already has this permission',
                    'error' => 'permission_already_assigned',
                ], 409);
            }

            $user->givePermissionTo($validated['permission']);

            Log::info('Permission assigned to user', [
                'user_id' => $user->id,
                'permission' => $validated['permission'],
                'assigned_by' => $request->user()->id,
            ]);

            return response()->json([
                'message' => 'Permission assigned successfully',
                'user' => $user->load('permissions'),
            ], 200);
        } catch (Exception $e) {
            Log::error('Assign permission error', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'message' => 'An error occurred while assigning permission',
                'error' => 'assign_permission_failed',
            ], 500);
        }
    }

    /**
     * Remove a permission from a user
     */
    public function removePermission(Request $request, User $user, $permission)
    {
        try {
            if (!$user->hasPermissionTo($permission)) {
                return response()->json([
                    'message' => 'User does not have this permission',
                    'error' => 'permission_not_assigned',
                ], 404);
            }

            $user->revokePermissionTo($permission);

            Log::info('Permission removed from user', [
                'user_id' => $user->id,
                'permission' => $permission,
                'removed_by' => $request->user()->id,
            ]);

            return response()->json([
                'message' => 'Permission removed successfully',
                'user' => $user->load('permissions'),
            ], 200);
        } catch (Exception $e) {
            Log::error('Remove permission error', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
                'permission' => $permission,
            ]);

            return response()->json([
                'message' => 'An error occurred while removing permission',
                'error' => 'remove_permission_failed',
            ], 500);
        }
    }

    /**
     * List all roles
     */
    public function listRoles()
    {
        try {
            $roles = Role::with('permissions')->get();

            return response()->json([
                'message' => 'Roles retrieved successfully',
                'roles' => $roles,
            ], 200);
        } catch (Exception $e) {
            Log::error('List roles error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'An error occurred while retrieving roles',
                'error' => 'list_roles_failed',
            ], 500);
        }
    }

    /**
     * List all permissions
     */
    public function listPermissions()
    {
        try {
            $permissions = Permission::all();

            return response()->json([
                'message' => 'Permissions retrieved successfully',
                'permissions' => $permissions,
            ], 200);
        } catch (Exception $e) {
            Log::error('List permissions error', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'An error occurred while retrieving permissions',
                'error' => 'list_permissions_failed',
            ], 500);
        }
    }
}
