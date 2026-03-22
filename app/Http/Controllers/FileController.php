<?php

namespace App\Http\Controllers;

use App\Models\File;
use App\Services\FileService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class FileController extends Controller
{
    /**
     * Initialize the controller.
     */
    public function __construct(private FileService $fileService)
    {
    }

    /**
     * Get all files for authenticated user.
     */
    public function index(Request $request): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $files = $this->fileService->getUserFiles($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'data' => $files,
        ]);
    }

    /**
     * Upload a file.
     */
    public function upload(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:102400', // 100MB max
            'folder' => 'nullable|string|max:255',
        ]);

        $this->fileService->setUser($request->user());
        $file = $this->fileService->upload(
            $request->file('file'),
            $validated['folder'] ?? null
        );

        if (!$file) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload file',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => 'File uploaded successfully',
            'data' => $file,
        ], 201);
    }

    /**
     * Upload multiple files.
     */
    public function uploadMultiple(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'file|max:102400',
            'folder' => 'nullable|string|max:255',
        ]);

        $this->fileService->setUser($request->user());
        $files = $this->fileService->uploadMultiple(
            $validated['files'],
            $validated['folder'] ?? null
        );

        if (empty($files)) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to upload files',
            ], 500);
        }

        return response()->json([
            'success' => true,
            'message' => count($files) . ' files uploaded successfully',
            'count' => count($files),
            'data' => $files,
        ], 201);
    }

    /**
     * Get file by ID.
     */
    public function show(Request $request, File $file): JsonResponse
    {
        if ($file->user_id !== $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $file,
        ]);
    }

    /**
     * Delete a file (soft delete).
     */
    public function destroy(Request $request, File $file): JsonResponse
    {
        $this->fileService->setUser($request->user());

        if (!$this->fileService->delete($file)) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to delete file',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'File deleted successfully',
        ]);
    }

    /**
     * Permanently delete a file.
     */
    public function forceDelete(Request $request, File $file): JsonResponse
    {
        $this->fileService->setUser($request->user());

        if (!$this->fileService->forceDelete($file)) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to permanently delete file',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'File permanently deleted',
        ]);
    }

    /**
     * Get files by folder.
     */
    public function getByFolder(Request $request, string $folder): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $files = $this->fileService->getFilesByFolder($folder, $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'folder' => $folder,
            'data' => $files,
        ]);
    }

    /**
     * Search files.
     */
    public function search(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => 'required|string|min:1',
        ]);

        $this->fileService->setUser($request->user());
        $files = $this->fileService->search($validated['q'], $request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'query' => $validated['q'],
            'count' => $files->total(),
            'data' => $files,
        ]);
    }

    /**
     * Get file statistics.
     */
    public function statistics(Request $request): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $stats = $this->fileService->getStatistics();

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Get folders.
     */
    public function getFolders(Request $request): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $folders = $this->fileService->getFolders();

        return response()->json([
            'success' => true,
            'count' => count($folders),
            'data' => $folders,
        ]);
    }

    /**
     * Get folder statistics.
     */
    public function folderStatistics(Request $request, string $folder): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $stats = $this->fileService->getFolderStatistics($folder);

        return response()->json([
            'success' => true,
            'data' => $stats,
        ]);
    }

    /**
     * Move file to folder.
     */
    public function moveToFolder(Request $request, File $file): JsonResponse
    {
        $validated = $request->validate([
            'folder' => 'required|string|max:255',
        ]);

        $this->fileService->setUser($request->user());

        if (!$this->fileService->moveToFolder($file, $validated['folder'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot move file',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'File moved successfully',
            'data' => $file->refresh(),
        ]);
    }

    /**
     * Rename file.
     */
    public function rename(Request $request, File $file): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $this->fileService->setUser($request->user());

        if (!$this->fileService->rename($file, $validated['name'])) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot rename file',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'message' => 'File renamed successfully',
            'data' => $file->refresh(),
        ]);
    }

    /**
     * Get download link.
     */
    public function download(Request $request, File $file): JsonResponse
    {
        $this->fileService->setUser($request->user());
        $link = $this->fileService->getDownloadLink($file);

        if (!$link) {
            return response()->json([
                'success' => false,
                'message' => 'Cannot download file',
            ], 403);
        }

        return response()->json([
            'success' => true,
            'url' => $link,
        ]);
    }

    /**
     * Get image files.
     */
    public function getImages(Request $request): JsonResponse
    {
        $files = File::byUser($request->user()->id)
            ->images()
            ->recent()
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'count' => $files->total(),
            'data' => $files,
        ]);
    }

    /**
     * Get document files.
     */
    public function getDocuments(Request $request): JsonResponse
    {
        $files = File::byUser($request->user()->id)
            ->documents()
            ->recent()
            ->paginate($request->input('per_page', 15));

        return response()->json([
            'success' => true,
            'count' => $files->total(),
            'data' => $files,
        ]);
    }
}
