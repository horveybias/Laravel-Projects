<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\PostController;
use App\Http\Controllers\RoleController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public auth routes
Route::post('/auth/register', [AuthController::class, 'register']);
Route::post('/auth/login', [AuthController::class, 'login']);

// Protected routes
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return response()->json([
            'user' => $request->user(),
            'roles' => $request->user()->roles,
            'permissions' => $request->user()->permissions,
        ]);
    });
    
    Route::post('/auth/logout', [AuthController::class, 'logout']);
    Route::get('/auth/me', [AuthController::class, 'me']);
    Route::post('/auth/revoke-all-tokens', [AuthController::class, 'revokeAllTokens']);
    
    // Post routes with permissions
    Route::get('posts', [PostController::class, 'index'])->middleware('permission:view posts');
    Route::post('posts', [PostController::class, 'store'])->middleware('permission:create posts');
    Route::get('posts/{post}', [PostController::class, 'show'])->middleware('permission:view posts');
    Route::patch('posts/{post}', [PostController::class, 'update'])->middleware('permission:edit posts');
    Route::delete('posts/{post}', [PostController::class, 'destroy'])->middleware('permission:delete posts');

    // Notification routes
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/', [NotificationController::class, 'getNotifications'])->name('index');
        Route::get('/unread', [NotificationController::class, 'getUnreadNotifications'])->name('unread');
        Route::get('/statistics', [NotificationController::class, 'getStatistics'])->name('statistics');
        Route::patch('/{id}/read', [NotificationController::class, 'markAsRead'])->name('mark-read');
        Route::patch('/read-all', [NotificationController::class, 'markAllAsRead'])->name('mark-all-read');
        Route::delete('/{id}', [NotificationController::class, 'deleteNotification'])->name('destroy');
        Route::delete('/', [NotificationController::class, 'deleteAllNotifications'])->name('destroy-all');
        Route::post('/test/welcome', [NotificationController::class, 'sendTestWelcomeNotification'])->name('test-welcome');
    });

    // Role management routes
    Route::middleware('role:admin')->group(function () {
        Route::post('/users/{user}/roles', [RoleController::class, 'assignRole']);
        Route::delete('/users/{user}/roles/{role}', [RoleController::class, 'removeRole']);
        Route::post('/users/{user}/permissions', [RoleController::class, 'assignPermission']);
        Route::delete('/users/{user}/permissions/{permission}', [RoleController::class, 'removePermission']);
        Route::get('/roles', [RoleController::class, 'listRoles']);
        Route::get('/permissions', [RoleController::class, 'listPermissions']);
    });
});

