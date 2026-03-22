<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\EloquentExampleController;
use App\Http\Controllers\FileController;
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

    // Eloquent ORM Example Routes
    Route::prefix('eloquent')->name('eloquent.')->group(function () {
        Route::get('/posts', [EloquentExampleController::class, 'getAllPosts'])->name('all-posts');
        Route::get('/posts/published', [EloquentExampleController::class, 'getPublishedPosts'])->name('published');
        Route::get('/posts/search', [EloquentExampleController::class, 'searchPosts'])->name('search');
        Route::get('/posts/stats', [EloquentExampleController::class, 'getPostStats'])->name('stats');
        Route::get('/posts/advanced', [EloquentExampleController::class, 'getAdvancedPostList'])->name('advanced');
        Route::get('/posts/last-days', [EloquentExampleController::class, 'getPostsFromLastDays'])->name('last-days');
        Route::post('/posts', [EloquentExampleController::class, 'createPost'])->name('create');
        Route::patch('/posts/{post}', [EloquentExampleController::class, 'updatePost'])->name('update');
        Route::delete('/posts/{post}', [EloquentExampleController::class, 'deletePost'])->name('delete');
        Route::patch('/posts/{post}/publish', [EloquentExampleController::class, 'publishPost'])->name('publish');
        Route::patch('/posts/{post}/unpublish', [EloquentExampleController::class, 'unpublishPost'])->name('unpublish');
        Route::post('/posts/batch-publish', [EloquentExampleController::class, 'batchPublishPosts'])->name('batch-publish');
        Route::get('/users/{user}/posts', [EloquentExampleController::class, 'getUserPosts'])->name('user-posts');
        Route::get('/users/{user}/stats', [EloquentExampleController::class, 'getUserStats'])->name('user-stats');
    });

    // File Management Routes
    Route::prefix('files')->name('files.')->group(function () {
        Route::get('/', [FileController::class, 'index'])->name('index');
        Route::post('/upload', [FileController::class, 'upload'])->name('upload');
        Route::post('/upload-multiple', [FileController::class, 'uploadMultiple'])->name('upload-multiple');
        Route::get('/statistics', [FileController::class, 'statistics'])->name('statistics');
        Route::get('/folders', [FileController::class, 'getFolders'])->name('folders');
        Route::get('/folders/{folder}', [FileController::class, 'getByFolder'])->name('by-folder');
        Route::get('/folders/{folder}/statistics', [FileController::class, 'folderStatistics'])->name('folder-stats');
        Route::get('/search', [FileController::class, 'search'])->name('search');
        Route::get('/images', [FileController::class, 'getImages'])->name('images');
        Route::get('/documents', [FileController::class, 'getDocuments'])->name('documents');
        Route::get('/{file}', [FileController::class, 'show'])->name('show');
        Route::get('/{file}/download', [FileController::class, 'download'])->name('download');
        Route::patch('/{file}/rename', [FileController::class, 'rename'])->name('rename');
        Route::patch('/{file}/move', [FileController::class, 'moveToFolder'])->name('move');
        Route::delete('/{file}', [FileController::class, 'destroy'])->name('destroy');
        Route::delete('/{file}/permanent', [FileController::class, 'forceDelete'])->name('force-delete');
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

