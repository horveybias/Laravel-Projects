<?php

namespace App\Http\Controllers;

use App\Models\Post;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EloquentExampleController extends Controller
{
    /**
     * Get all posts with author information (eager loaded)
     */
    public function getAllPosts(): JsonResponse
    {
        $posts = Post::with('author')
            ->latest()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }

    /**
     * Get published posts only
     */
    public function getPublishedPosts(): JsonResponse
    {
        $posts = Post::published()
            ->with('author')
            ->recent()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }

    /**
     * Search posts
     */
    public function searchPosts(Request $request): JsonResponse
    {
        $search = $request->input('q');

        if (!$search) {
            return response()->json([
                'success' => false,
                'message' => 'Search query required',
            ], 400);
        }

        $posts = Post::search($search)
            ->with('author')
            ->paginate(15);

        return response()->json([
            'success' => true,
            'count' => $posts->total(),
            'data' => $posts,
        ]);
    }

    /**
     * Get user with all their posts
     */
    public function getUserPosts(User $user): JsonResponse
    {
        $user->load('posts', 'publishedPosts');

        return response()->json([
            'success' => true,
            'user' => $user,
            'total_posts' => $user->posts()->count(),
            'published_posts' => $user->publishedPosts()->count(),
        ]);
    }

    /**
     * Create a new post
     */
    public function createPost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'message' => 'required|string',
            'status' => 'required|in:draft,published',
        ]);

        $post = $request->user()->posts()->create([
            'title' => $validated['title'],
            'message' => $validated['message'],
            'status' => $validated['status'],
            'slug' => Str::slug($validated['title']),
            'published_at' => $validated['status'] === 'published' ? now() : null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Post created successfully',
            'data' => $post->load('author'),
        ], 201);
    }

    /**
     * Update a post
     */
    public function updatePost(Request $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $validated = $request->validate([
            'title' => 'sometimes|string|max:255',
            'message' => 'sometimes|string',
            'status' => 'sometimes|in:draft,published',
        ]);

        // Update slug if title changed
        if (isset($validated['title'])) {
            $validated['slug'] = Str::slug($validated['title']);
        }

        // Set published_at based on status
        if (isset($validated['status'])) {
            $validated['published_at'] = $validated['status'] === 'published' ? now() : null;
        }

        $post->update($validated);

        return response()->json([
            'success' => true,
            'message' => 'Post updated successfully',
            'data' => $post->fresh()->load('author'),
        ]);
    }

    /**
     * Delete a post
     */
    public function deletePost(Request $request, Post $post): JsonResponse
    {
        $this->authorize('delete', $post);

        $post->delete();

        return response()->json([
            'success' => true,
            'message' => 'Post deleted successfully',
        ]);
    }

    /**
     * Get post statistics
     */
    public function getPostStats(): JsonResponse
    {
        $stats = [
            'total_posts' => Post::count(),
            'published_posts' => Post::published()->count(),
            'draft_posts' => Post::draft()->count(),
            'total_users' => User::count(),
            'users_with_posts' => User::has('posts')->count(),
            'recent_posts' => Post::latest()->take(5)->get(),
        ];

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get user statistics
     */
    public function getUserStats(User $user): JsonResponse
    {
        $stats = [
            'total_posts' => $user->posts()->count(),
            'published_posts' => $user->publishedPosts()->count(),
            'draft_posts' => $user->draftPosts()->count(),
            'latest_post' => $user->posts()->latest()->first(),
            'initials' => $user->getInitials(),
            'email_verified' => $user->isEmailVerified(),
            'unread_notifications' => $user->unreadNotificationsCount(),
        ];

        return response()->json([
            'success' => true,
            'user' => $user,
            'statistics' => $stats,
        ]);
    }

    /**
     * Publish a post
     */
    public function publishPost(Request $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        if ($post->trashed()) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot publish deleted post',
            ], 400);
        }

        $post->publish();

        return response()->json([
            'success' => true,
            'message' => 'Post published successfully',
            'data' => $post->refresh(),
        ]);
    }

    /**
     * Unpublish a post
     */
    public function unpublishPost(Request $request, Post $post): JsonResponse
    {
        $this->authorize('update', $post);

        $post->unpublish();

        return response()->json([
            'success' => true,
            'message' => 'Post unpublished successfully',
            'data' => $post->refresh(),
        ]);
    }

    /**
     * Get posts from specific time period
     */
    public function getPostsFromLastDays(Request $request): JsonResponse
    {
        $days = $request->input('days', 7);

        $posts = Post::fromLastDays($days)
            ->with('author')
            ->recent()
            ->paginate(15);

        return response()->json([
            'success' => true,
            'days' => $days,
            'count' => $posts->total(),
            'data' => $posts,
        ]);
    }

    /**
     * Batch operations example
     */
    public function batchPublishPosts(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'post_ids' => 'required|array',
            'post_ids.*' => 'integer|exists:posts,id',
        ]);

        $count = Post::whereIn('id', $validated['post_ids'])
            ->update([
                'status' => 'published',
                'published_at' => now(),
            ]);

        return response()->json([
            'success' => true,
            'message' => "{$count} posts published",
            'count' => $count,
        ]);
    }

    /**
     * Complex query example
     */
    public function getAdvancedPostList(Request $request): JsonResponse
    {
        $query = Post::with('author')
            ->where('status', 'published');

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->input('user_id'));
        }

        // Search
        if ($request->has('search')) {
            $query->search($request->input('search'));
        }

        // Filter by date range
        if ($request->has('from_date') && $request->has('to_date')) {
            $query->whereBetween('published_at', [
                $request->input('from_date'),
                $request->input('to_date'),
            ]);
        }

        // Sort
        $sortBy = $request->input('sort_by', 'created_at');
        $sortOrder = $request->input('sort_order', 'desc');
        $query->orderBy($sortBy, $sortOrder);

        $posts = $query->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $posts,
        ]);
    }
}
