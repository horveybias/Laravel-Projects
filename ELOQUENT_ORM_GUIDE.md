# Laravel Eloquent ORM Guide

## Overview

Eloquent is Laravel's powerful ORM (Object-Relational Mapping) system that makes database operations simple and intuitive. It provides a clean, elegant way to interact with your database.

## Your Models

### User Model
Located at [app/Models/User.php](app/Models/User.php)

### Post Model
Located at [app/Models/Post.php](app/Models/Post.php)

## Basic Operations

### Creating Records

```php
// Create a new post
$post = Post::create([
    'title' => 'My First Post',
    'message' => 'This is the content',
    'user_id' => 1,
    'slug' => 'my-first-post',
    'status' => 'draft',
]);

// Create multiple
Post::insert([
    ['title' => 'Post 1', 'message' => 'Content 1', 'user_id' => 1],
    ['title' => 'Post 2', 'message' => 'Content 2', 'user_id' => 2],
]);

// Create and assign
$user = User::find(1);
$post = $user->posts()->create([
    'title' => 'New Post',
    'message' => 'Content here',
]);
```

### Reading Records

```php
// Get all posts
$posts = Post::all();

// Find by ID
$post = Post::find(1);

// Find by column
$post = Post::where('slug', 'my-first-post')->first();

// Get multiple
$posts = Post::whereIn('id', [1, 2, 3])->get();

// Paginate
$posts = Post::paginate(15);

// Count
$count = Post::count();

// Exists
$exists = Post::where('slug', 'my-post')->exists();
```

### Updating Records

```php
// Update a model
$post = Post::find(1);
$post->title = 'Updated Title';
$post->save();

// Update using update method
$post->update([
    'title' => 'New Title',
    'message' => 'New content',
]);

// Update many
Post::whereIn('id', [1, 2, 3])->update(['status' => 'published']);

// Increment/Decrement
Post::where('id', 1)->increment('views');
Post::where('id', 1)->decrement('views', 5);

// Publish a post (custom method)
$post->publish();

// Unpublish a post
$post->unpublish();
```

### Deleting Records

```php
// Delete a model (soft delete - won't actually remove)
$post = Post::find(1);
$post->delete();

// Force delete (permanently remove)
$post->forceDelete();

// Delete many
Post::whereIn('id', [1, 2, 3])->delete();

// Delete all (dangerous!)
Post::truncate();

// Restore soft deleted
$post->restore();
```

## Relationships

### One-to-Many: User → Posts

```php
// Get all posts by a user
$user = User::find(1);
$posts = $user->posts()->get();

// Get published posts only
$published = $user->publishedPosts()->get();

// Get draft posts
$drafts = $user->draftPosts()->get();

// Get post count
$count = $user->posts()->count();

// Create a post for the user
$post = $user->posts()->create([
    'title' => 'My Post',
    'message' => 'Content',
]);
```

### Inverse Relationship: Post → User

```php
// Get the author of a post
$post = Post::find(1);
$author = $post->author;
$name = $post->author->name;

// Update the author
$post->user_id = 2;
$post->save();
```

### Eager Loading (Prevent N+1 Queries)

```php
// Without eager loading (bad - N+1 problem)
$posts = Post::all();
foreach ($posts as $post) {
    echo $post->author->name; // Queries DB each iteration
}

// With eager loading (good)
$posts = Post::with('author')->get();
foreach ($posts as $post) {
    echo $post->author->name; // No extra queries
}

// Multiple relationships
$posts = Post::with(['author', 'comments'])->get();

// Nested relationships
$posts = Post::with('author.roles')->get();
```

## Query Scopes

Scopes are reusable query filters. Your models include several:

### Local Scopes (Chainable)

```php
// Get published posts
$published = Post::published()->get();

// Get draft posts
$drafts = Post::draft()->get();

// Get posts by specific user
$userPosts = Post::byUser(1)->get();

// Search posts
$results = Post::search('Laravel')->get();

// Get recent posts
$recent = Post::recent()->get();

// Get posts from last 7 days
$recent = Post::fromLastDays(7)->get();

// Chain multiple scopes
$results = Post::published()->byUser(1)->recent()->get();
```

### Global Scopes

Global scopes automatically apply to all queries. Soft deletes use a global scope:

```php
// Regular query excludes soft deleted posts
$posts = Post::all(); // Only non-deleted

// Include soft deleted
$posts = Post::withTrashed()->get();

// Only soft deleted
$posts = Post::onlyTrashed()->get();

// Force delete soft deleted
Post::onlyTrashed()->forceDelete();
```

## Query Operators

### Where Clauses

```php
// Simple where
Post::where('user_id', 1)->get();

// Comparison operators
Post::where('views', '>', 100)->get();
Post::where('views', '>=', 50)->get();
Post::where('title', 'like', '%Laravel%')->get();

// Multiple conditions (AND)
Post::where('user_id', 1)
    ->where('status', 'published')
    ->get();

// OR conditions
Post::where('user_id', 1)
    ->orWhere('user_id', 2)
    ->get();

// In array
Post::whereIn('status', ['published', 'scheduled'])->get();

// Not in array
Post::whereNotIn('id', [1, 2, 3])->get();

// Null checks
Post::whereNull('published_at')->get();
Post::whereNotNull('published_at')->get();

// Between
Post::whereBetween('views', [100, 1000])->get();

// Date comparisons
Post::whereDate('published_at', '2026-03-22')->get();
Post::whereYear('published_at', 2026)->get();
Post::whereMonth('published_at', 3)->get();
```

### Ordering

```php
// Order by
Post::orderBy('created_at', 'desc')->get();
Post::orderBy('title', 'asc')->get();

// Multiple order by
Post::orderBy('status', 'asc')
    ->orderBy('created_at', 'desc')
    ->get();

// Latest (shorthand for desc)
Post::latest()->get(); // Latest by created_at
Post::latest('published_at')->get(); // Latest by published_at

// Oldest
Post::oldest()->get();
```

### Limiting

```php
// Limit
Post::limit(10)->get();

// Skip and limit (pagination)
Post::skip(10)->limit(10)->get();

// First
Post::first();

// Last
Post::latest()->first();

// Get with limit
Post::take(5)->get();
```

## Aggregations

```php
// Count
$count = Post::count();
$count = Post::where('status', 'published')->count();

// Max/Min/Avg/Sum
$max_views = Post::max('views');
$min_views = Post::min('views');
$avg_views = Post::avg('views');
$total_views = Post::sum('views');

// Group by
Post::groupBy('user_id')->get();
Post::groupBy('user_id')->select('user_id', DB::raw('count(*) as count'))->get();

// Having
Post::groupBy('user_id')
    ->havingRaw('count(*) > 5')
    ->get();
```

## Usefulness of Attributes

### Accessors and Mutators

```php
// Get full title (accessor)
$post = Post::find(1);
echo $post->full_title; // Uses getFullTitleAttribute()

// Automatically casted
$post->published_at; // Returns Carbon instance, not string
```

## Custom Methods

Your models have custom methods:

```php
// User methods
$user = User::find(1);
$user->getFullName();
$user->getInitials();
$user->isEmailVerified();
$user->markEmailAsVerified();
$user->unreadNotificationsCount();

// Post methods
$post = Post::find(1);
$post->publish(); // Publish the post
$post->unpublish(); // Unpublish the post
```

## Useful Query Methods

```php
// Distinct
Post::distinct()->select('user_id')->get();

// Select specific columns
Post::select('id', 'title', 'user_id')->get();

// Pluck (get single column)
$titles = Post::pluck('title'); // Collection of titles
$emails = User::pluck('email'); // Collection of emails
$titleById = Post::pluck('title', 'id'); // Array with id as key

// Get as Array
$array = Post::toArray();

// Chunk (process large datasets)
Post::chunk(100, function ($posts) {
    foreach ($posts as $post) {
        // Process each post
    }
});

// Lazy (Laravel 11+)
Post::lazy()->each(function ($post) {
    // Process
});
```

## Transactions

```php
// Begin transaction
DB::beginTransaction();
try {
    $user = User::create([...]);
    $post = $user->posts()->create([...]);
    DB::commit();
} catch (Exception $e) {
    DB::rollBack();
}

// Using closure
DB::transaction(function () {
    $user = User::create([...]);
    $post = $user->posts()->create([...]);
});
```

## Timestamps

Eloquent automatically manages `created_at` and `updated_at`:

```php
// Automatically set
$post = Post::create(['title' => 'Test']);
// created_at and updated_at are automatically set to now()

// Updating also updates updated_at
$post->update(['title' => 'Updated']);

// Disable timestamps
class Post extends Model {
    public $timestamps = false;
}

// Custom timestamp column names
class Post extends Model {
    const CREATED_AT = 'creation_date';
    const UPDATED_AT = 'modification_date';
}

// Manually set
$post->created_at = now()->subDays(30);
$post->save();
```

## Soft Deletes

Posts use soft deletes - they're not permanently removed:

```php
// Delete (soft delete)
$post->delete();

// Check if soft deleted
$post->trashed();

// Restore
$post->restore();

// Permanently delete
$post->forceDelete();

// Include soft deleted in queries
Post::withTrashed()->get();

// Only soft deleted
Post::onlyTrashed()->get();
```

## Advanced Examples

### Get user with their posts count

```php
$user = User::withCount('posts')->find(1);
echo $user->posts_count;
```

### Get user with their latest post

```php
$user = User::with('posts')->latest()->first();
echo $user->posts->first()->title;
```

### Search and filter

```php
$results = Post::search('Laravel')
    ->published()
    ->byUser(1)
    ->recent()
    ->paginate(15);
```

### Complex query

```php
$stats = Post::where('status', 'published')
    ->with('author')
    ->where('created_at', '>=', now()->subMonth())
    ->orderBy('views', 'desc')
    ->limit(10)
    ->get();
```

## Performance Tips

1. **Use Eager Loading** - Avoid N+1 queries with `with()`
2. **Select Specific Columns** - Use `select()` not `get()`
3. **Use Pagination** - `paginate()` instead of `get()` for large datasets
4. **Add Indexes** - Database indexes on frequently queried columns
5. **Cache Results** - Use Redis/Memcached for frequently accessed data
6. **Use Chunks** - Process large datasets with `chunk()`
7. **Lazy Evaluate** - Use `lazy()` for memory efficiency

## Useful Links

- [Laravel Eloquent Documentation](https://laravel.com/docs/eloquent)
- [Query Builder Documentation](https://laravel.com/docs/queries)
- [Relationships Documentation](https://laravel.com/docs/eloquent-relationships)

## Tinker Testing

Test your queries using Tinker:

```bash
php artisan tinker
```

Then in Tinker:

```php
>>> $post = Post::find(1);
>>> $post->author->name;
>>> Post::published()->get();
>>> User::with('posts')->get();
```
