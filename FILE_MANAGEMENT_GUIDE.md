# Laravel File Management Guide

## Overview

Complete file management system for your Laravel application with upload, download, organization, and storage capabilities.

## Features

✅ **File Upload** - Single and multiple file uploads
✅ **File Organization** - Organize files into folders
✅ **File Search** - Search files by name
✅ **File Statistics** - Get file counts and storage info
✅ **File Types** - Filter images, documents, etc.
✅ **Soft Deletes** - Files can be restored
✅ **File Validation** - Validate file type and size
✅ **Download Links** - Generate secure download URLs
✅ **Metadata** - Store additional file information

## File Model

Located at [app/Models/File.php](app/Models/File.php)

### File Attributes

```php
$file->id                 // Unique file ID
$file->user_id            // Owner of the file
$file->filename           // Stored filename (unique)
$file->original_name      // Original uploaded filename
$file->mime_type          // File MIME type
$file->size               // File size in bytes
$file->path               // Relative storage path
$file->disk               // Storage disk (public/private)
$file->folder             // Organization folder
$file->metadata           // JSON metadata
$file->uploaded_at        // Upload timestamp
$file->created_at         // Creation timestamp
$file->updated_at         // Last updated timestamp
```

## File Service

Located at [app/Services/FileService.php](app/Services/FileService.php)

### Usage Examples

```php
use App\Services\FileService;

$fileService = new FileService();
$fileService->setUser($user);
$fileService->setDisk('public'); // Optional

// Upload a file
$file = $fileService->upload($request->file('file'), 'folder_name');

// Upload multiple
$files = $fileService->uploadMultiple($request->file('files'), 'folder_name');

// Get user files
$files = $fileService->getUserFiles(15); // 15 per page

// Search files
$results = $fileService->search('search_term');

// Get statistics
$stats = $fileService->getStatistics();

// Get folders
$folders = $fileService->getFolders();

// Move file to folder
$fileService->moveToFolder($file, 'new_folder');

// Rename file
$fileService->rename($file, 'new_name.pdf');

// Delete (soft)
$fileService->delete($file);

// Delete (permanent)
$fileService->forceDelete($file);
```

## API Endpoints

### Upload Endpoints

#### Upload Single File
**POST** `/api/files/upload`

**Headers:**
```
Authorization: Bearer TOKEN
Content-Type: multipart/form-data
```

**Body:**
```
file: (binary file)
folder: folder_name (optional)
```

**Response:**
```json
{
  "success": true,
  "message": "File uploaded successfully",
  "data": {
    "id": 1,
    "user_id": 1,
    "filename": "document_1711190400_abc12345.pdf",
    "original_name": "document.pdf",
    "mime_type": "application/pdf",
    "size": 1024000,
    "path": "uploads/documents/document_1711190400_abc12345.pdf",
    "folder": "documents",
    "uploaded_at": "2026-03-22T10:30:00.000000Z"
  }
}
```

#### Upload Multiple Files
**POST** `/api/files/upload-multiple`

**Body:**
```
files[]: (multiple files)
folder: folder_name (optional)
```

**Response:**
```json
{
  "success": true,
  "message": "3 files uploaded successfully",
  "count": 3,
  "data": [...]
}
```

### File List Endpoints

#### Get All Files
**GET** `/api/files`

**Query Parameters:**
- `per_page` - Results per page (default: 15)

**Response:**
```json
{
  "success": true,
  "data": {
    "data": [...],
    "links": {...},
    "meta": {...}
  }
}
```

#### Get Files by Folder
**GET** `/api/files/folders/{folder}`

**Response:**
```json
{
  "success": true,
  "folder": "documents",
  "data": {...}
}
```

#### Get Image Files
**GET** `/api/files/images`

Returns only image files (mime type starts with `image/`)

#### Get Document Files
**GET** `/api/files/documents`

Returns only document files (PDF, Word, Excel, etc.)

### File Details

#### Get File Details
**GET** `/api/files/{file}`

**Response:**
```json
{
  "success": true,
  "data": {
    "id": 1,
    "filename": "document.pdf",
    "original_name": "My Document.pdf",
    "size": 1024000,
    "mime_type": "application/pdf",
    "folder": "documents",
    "uploaded_at": "2026-03-22T10:30:00.000000Z"
  }
}
```

#### Get Download Link
**GET** `/api/files/{file}/download`

**Response:**
```json
{
  "success": true,
  "url": "http://localhost:8000/storage/uploads/documents/document.pdf"
}
```

### Search Endpoint

#### Search Files
**GET** `/api/files/search?q=search_term`

**Query Parameters:**
- `q` - Search query (required)
- `per_page` - Results per page (default: 15)

**Response:**
```json
{
  "success": true,
  "query": "search_term",
  "count": 5,
  "data": [...]
}
```

### Statistics Endpoints

#### Get User File Statistics
**GET** `/api/files/statistics`

**Response:**
```json
{
  "success": true,
  "data": {
    "total_files": 25,
    "total_size": 104857600,
    "total_size_formatted": "100 MB",
    "images_count": 10,
    "documents_count": 5,
    "largest_file": {...},
    "recently_uploaded": [...]
  }
}
```

#### Get Folder Statistics
**GET** `/api/files/folders/{folder}/statistics`

**Response:**
```json
{
  "success": true,
  "data": {
    "folder": "documents",
    "total_files": 10,
    "total_size": 52428800,
    "total_size_formatted": "50 MB"
  }
}
```

#### Get Folders List
**GET** `/api/files/folders`

**Response:**
```json
{
  "success": true,
  "count": 3,
  "data": [
    {
      "name": "documents",
      "count": 10,
      "size": 52428800
    },
    {
      "name": "images",
      "count": 15,
      "size": 52428800
    }
  ]
}
```

### File Operations

#### Rename File
**PATCH** `/api/files/{file}/rename`

**Body:**
```json
{
  "name": "New Filename.pdf"
}
```

#### Move File to Folder
**PATCH** `/api/files/{file}/move`

**Body:**
```json
{
  "folder": "new_folder_name"
}
```

#### Delete File (Soft Delete)
**DELETE** `/api/files/{file}`

File is soft-deleted and can be restored.

#### Permanently Delete File
**DELETE** `/api/files/{file}/permanent`

File is permanently deleted from storage and database.

## File Model Methods

### Relationship Methods

```php
// Get file owner
$file->user;

// Get all files by user
$user->files();
```

### Query Scopes

```php
// Get image files
File::images()->get();

// Get document files
File::documents()->get();

// Get files by user
File::byUser(1)->get();

// Get files by folder
File::byFolder('documents')->get();

// Get files by mime type
File::byMimeType('application/pdf')->get();

// Order by upload time (newest first)
File::recent()->get();

// Order by file size (largest first)
File::largest()->get();
```

### Helper Methods

```php
$file = File::find(1);

// Get file URL
$file->getUrl();

// Get full file path
$file->getFullPath();

// Get human-readable size
$file->getHumanSize(); // "100 MB"

// Get file extension
$file->getExtension(); // "pdf"

// Check file type
$file->isImage();      // bool
$file->isPdf();        // bool
$file->isDocument();   // bool

// Delete from storage
$file->deleteFromStorage();

// Restore soft-deleted file
$file->restore();
```

## Configuration

### Storage Configuration

Edit `config/filesystems.php` to configure storage disks:

```php
'disks' => [
    'public' => [
        'driver' => 'local',
        'root' => storage_path('app/public'),
        'url' => env('APP_URL').'/storage',
        'visibility' => 'public',
    ],

    'private' => [
        'driver' => 'local',
        'root' => storage_path('app/private'),
        'visibility' => 'private',
    ],
],
```

### File Validation

Edit upload validation in controller:

```php
'file' => 'required|file|max:102400', // 100MB max

// Specific file types
'file' => 'required|file|mimes:pdf,doc,docx|max:102400',

// Image files only
'file' => 'required|image|mimes:jpeg,png,jpg,gif|max:102400',
```

## Upload Handling Examples

### Simple Upload in Controller

```php
namespace App\Http\Controllers;

use App\Services\FileService;
use Illuminate\Http\Request;

class DocumentController extends Controller
{
    public function store(Request $request, FileService $fileService)
    {
        $request->validate(['document' => 'required|file|max:102400']);
        
        $fileService->setUser($request->user());
        $file = $fileService->upload($request->file('document'), 'documents');
        
        return response()->json(['file' => $file]);
    }
}
```

### Model Integration

```php
// Attach file to post
$post = Post::find(1);
$file = $fileService->upload($request->file('attachment'), 'posts');
$post->file_id = $file->id;
$post->save();
```

## Storage Directory Structure

```
storage/
├── app/
│   ├── public/
│   │   └── uploads/
│   │       ├── documents/
│   │       │   └── file_1711190400_abc12345.pdf
│   │       ├── images/
│   │       │   └── photo_1711190400_abc12345.jpg
│   │       └── videos/
│   │           └── video_1711190400_abc12345.mp4
│   └── private/
│       └── sensitive_files/
│           └── contract_1711190400_abc12345.pdf
└── logs/
```

## Broadcasting to Public Storage

Link storage folder to public:

```bash
php artisan storage:link
```

This creates a symbolic link from `public/storage` to `storage/app/public`.

## File Cleanup

Remove old/deleted files:

```bash
php artisan storage:clean
```

Or create a scheduled job:

```php
// app/Console/Kernel.php
protected function schedule(Schedule $schedule)
{
    $schedule->call(function () {
        \App\Models\File::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(30))
            ->get()
            ->each->forceDelete();
    })->daily();
}
```

## File Size Limits

### Laravel Default

- post_max_size: 8MB
- upload_max_filesize: 2MB

### Increase Limits

Edit `.env` or `.htaccess`:

```
php_value upload_max_filesize 100M
php_value post_max_size 100M
```

## Security Best Practices

1. **Validate File Type**
```php
'file' => 'required|file|mimes:pdf,jpg,png'
```

2. **Validate File Size**
```php
'file' => 'required|file|max:102400' // 100MB
```

3. **Check File Ownership**
```php
if ($file->user_id !== auth()->user()->id) {
    abort(403);
}
```

4. **Store Sensitive Files Privately**
```php
$fileService->setDisk('private');
$file = $fileService->upload($request->file('document'));
```

5. **Use Signed URLs**
```php
return response()->download($file->getFullPath(), $file->original_name);
```

## Queuing File Operations

For large uploads, queue the operation:

```php
// Add to queue
dispatch(new ProcessFileUpload($file, $request->user()))
    ->onQueue('files');

// In job
public function handle()
{
    // Process file
    $this->generateThumbnail();
    $this->extractMetadata();
}
```

## Tinker Testing

```bash
php artisan tinker
```

```php
>>> $user = User::find(1);
>>> $files = $user->files()->get();
>>> $files->count();
>>> File::statistics()->get();
>>> File::images()->count();
```

## Troubleshooting

### Files not accessible

1. Run `php artisan storage:link`
2. Check `public/storage` symlink exists
3. Verify permissions: `chmod -R 755 storage`

### Upload fails

1. Check max file size in validation
2. Check PHP upload limits
3. Check disk space
4. Check file permissions on storage directory

### Files disappear

1. Check if soft deleted
2. Use `File::withTrashed()->get()`
3. Restore with `$file->restore()`

## Related Documentation

- [Laravel File Storage](https://laravel.com/docs/filesystem)
- [Laravel File Uploads](https://laravel.com/docs/requests#file-uploads)
- [Laravel Validation](https://laravel.com/docs/validation)
