<?php

namespace App\Services;

use App\Models\File;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class FileService
{
    protected User $user;
    protected string $disk = 'public';

    /**
     * Initialize the service for a user.
     */
    public function setUser(User $user): self
    {
        $this->user = $user;
        return $this;
    }

    /**
     * Set the storage disk.
     */
    public function setDisk(string $disk): self
    {
        $this->disk = $disk;
        return $this;
    }

    /**
     * Upload a file.
     */
    public function upload(UploadedFile $file, ?string $folder = null): ?File
    {
        try {
            // Generate unique filename
            $filename = $this->generateFilename($file);
            $path = $this->buildPath($folder, $filename);

            // Store the file
            $storagePath = Storage::disk($this->disk)->putFileAs(
                $folder ? "uploads/{$folder}" : 'uploads',
                $file,
                $filename
            );

            if (!$storagePath) {
                Log::error('Failed to store file', ['user_id' => $this->user->id]);
                return null;
            }

            // Create file record
            $fileRecord = File::create([
                'user_id' => $this->user->id,
                'filename' => $filename,
                'original_name' => $file->getClientOriginalName(),
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'path' => $storagePath,
                'disk' => $this->disk,
                'folder' => $folder,
                'metadata' => [
                    'extension' => $file->getClientOriginalExtension(),
                    'uploaded_from' => 'api',
                ],
            ]);

            Log::info("File uploaded successfully", [
                'user_id' => $this->user->id,
                'file_id' => $fileRecord->id,
                'filename' => $filename,
            ]);

            return $fileRecord;
        } catch (\Exception $e) {
            Log::error("File upload failed: {$e->getMessage()}", [
                'user_id' => $this->user->id,
                'trace' => $e->getTraceAsString(),
            ]);
            return null;
        }
    }

    /**
     * Upload multiple files.
     */
    public function uploadMultiple(array $files, ?string $folder = null): array
    {
        $uploaded = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $result = $this->upload($file, $folder);
                if ($result) {
                    $uploaded[] = $result;
                }
            }
        }

        return $uploaded;
    }

    /**
     * Delete a file.
     */
    public function delete(File $file): bool
    {
        try {
            // Check ownership
            if ($file->user_id !== $this->user->id) {
                Log::warning('Unauthorized file delete attempt', [
                    'user_id' => $this->user->id,
                    'file_id' => $file->id,
                ]);
                return false;
            }

            // Soft delete
            $file->delete();

            Log::info("File deleted", ['file_id' => $file->id, 'user_id' => $this->user->id]);
            return true;
        } catch (\Exception $e) {
            Log::error("File delete failed: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Permanently delete a file (hard delete).
     */
    public function forceDelete(File $file): bool
    {
        try {
            // Check ownership
            if ($file->user_id !== $this->user->id) {
                return false;
            }

            // Delete from storage
            $file->deleteFromStorage();

            // Hard delete from database
            $file->forceDelete();

            Log::info("File permanently deleted", ['file_id' => $file->id]);
            return true;
        } catch (\Exception $e) {
            Log::error("File force delete failed: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Get user's files.
     */
    public function getUserFiles(int $perPage = 15)
    {
        return File::byUser($this->user->id)
            ->recent()
            ->paginate($perPage);
    }

    /**
     * Get files by folder.
     */
    public function getFilesByFolder(string $folder, int $perPage = 15)
    {
        return File::byUser($this->user->id)
            ->byFolder($folder)
            ->recent()
            ->paginate($perPage);
    }

    /**
     * Search files.
     */
    public function search(string $query, int $perPage = 15)
    {
        return File::byUser($this->user->id)
            ->where(function ($q) use ($query) {
                $q->where('original_name', 'like', "%{$query}%")
                  ->orWhere('filename', 'like', "%{$query}%");
            })
            ->recent()
            ->paginate($perPage);
    }

    /**
     * Get file statistics.
     */
    public function getStatistics()
    {
        $files = File::byUser($this->user->id);

        return [
            'total_files' => $files->count(),
            'total_size' => $files->sum('size'),
            'total_size_formatted' => $this->formatBytes($files->sum('size')),
            'images_count' => $files->images()->count(),
            'documents_count' => $files->documents()->count(),
            'largest_file' => $files->largest()->first(),
            'recently_uploaded' => $files->recent()->take(5)->get(),
        ];
    }

    /**
     * Get folder statistics.
     */
    public function getFolderStatistics(string $folder)
    {
        $files = File::byUser($this->user->id)->byFolder($folder);

        return [
            'folder' => $folder,
            'total_files' => $files->count(),
            'total_size' => $files->sum('size'),
            'total_size_formatted' => $this->formatBytes($files->sum('size')),
        ];
    }

    /**
     * Get list of folders.
     */
    public function getFolders()
    {
        return File::byUser($this->user->id)
            ->distinct()
            ->pluck('folder')
            ->filter()
            ->values()
            ->map(function ($folder) {
                return [
                    'name' => $folder,
                    'count' => File::byUser($this->user->id)->byFolder($folder)->count(),
                    'size' => File::byUser($this->user->id)->byFolder($folder)->sum('size'),
                ];
            });
    }

    /**
     * Move file to folder.
     */
    public function moveToFolder(File $file, string $folder): bool
    {
        try {
            if ($file->user_id !== $this->user->id) {
                return false;
            }

            $file->update(['folder' => $folder]);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to move file: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Rename file.
     */
    public function rename(File $file, string $newName): bool
    {
        try {
            if ($file->user_id !== $this->user->id) {
                return false;
            }

            $file->update(['original_name' => $newName]);
            return true;
        } catch (\Exception $e) {
            Log::error("Failed to rename file: {$e->getMessage()}");
            return false;
        }
    }

    /**
     * Get download link.
     */
    public function getDownloadLink(File $file): ?string
    {
        if ($file->user_id !== $this->user->id) {
            return null;
        }

        return Storage::disk($this->disk)->url($file->path);
    }

    /**
     * Generate unique filename.
     */
    protected function generateFilename(UploadedFile $file): string
    {
        $extension = $file->getClientOriginalExtension();
        $name = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        
        return Str::slug($name) . '_' . time() . '_' . Str::random(8) . '.' . $extension;
    }

    /**
     * Build file path.
     */
    protected function buildPath(?string $folder, string $filename): string
    {
        if ($folder) {
            return "uploads/{$folder}/{$filename}";
        }
        return "uploads/{$filename}";
    }

    /**
     * Format bytes to human readable format.
     */
    protected function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $power = 0;

        while ($bytes >= 1024 && $power < count($units) - 1) {
            $bytes /= 1024;
            $power++;
        }

        return round($bytes, 2) . ' ' . $units[$power];
    }
}
