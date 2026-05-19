<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DriveActivity;
use App\Models\DriveFile;
use App\Models\DriveShare;
use App\Models\DriveVersion;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use ZipArchive;

class DriveController extends Controller
{
    /**
     * Display file manager (main drive view).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $folderId = $request->get('folder');
        $currentFolder = null;
        $breadcrumbs = [];

        if ($folderId) {
            $currentFolder = DriveFile::where('id', $folderId)
                ->where('user_id', $user->id)
                ->where('type', 'folder')
                ->notTrashed()
                ->firstOrFail();

            $breadcrumbs = $currentFolder->getBreadcrumbs();
        }

        $items = DriveFile::where('user_id', $user->id)
            ->inFolder($folderId)
            ->notTrashed()
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        // Storage stats
        $totalUsed = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->notTrashed()
            ->sum('size');

        return view('admin.drive.index', compact('items', 'currentFolder', 'breadcrumbs', 'totalUsed'));
    }

    /**
     * Display starred files.
     */
    public function starred(Request $request): View
    {
        $user = $request->user();

        $items = DriveFile::where('user_id', $user->id)
            ->starred()
            ->notTrashed()
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('admin.drive.starred', compact('items'));
    }

    /**
     * Display shared files.
     */
    public function shared(Request $request): View
    {
        $user = $request->user();

        // Files shared by me
        $sharedByMe = DriveShare::where('shared_by', $user->id)
            ->with(['file', 'sharedWith'])
            ->latest()
            ->get();

        // Files shared with me
        $sharedWithMe = DriveShare::where('shared_with', $user->id)
            ->with(['file', 'sharedBy'])
            ->latest()
            ->get();

        return view('admin.drive.shared', compact('sharedByMe', 'sharedWithMe'));
    }

    /**
     * Display trash.
     */
    public function trash(Request $request): View
    {
        $user = $request->user();

        $items = DriveFile::where('user_id', $user->id)
            ->trashed()
            ->orderBy('trashed_at', 'desc')
            ->get();

        return view('admin.drive.trash', compact('items'));
    }

    /**
     * Create a new folder.
     */
    public function createFolder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'parent_id' => ['nullable', 'exists:drive_files,id'],
        ]);

        $user = $request->user();

        // Verify parent belongs to user
        if ($validated['parent_id'] ?? null) {
            $parent = DriveFile::where('id', $validated['parent_id'])
                ->where('user_id', $user->id)
                ->where('type', 'folder')
                ->firstOrFail();
        }

        $folder = DriveFile::create([
            'user_id' => $user->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $validated['name'],
            'slug' => Str::slug($validated['name']) . '-' . Str::random(6),
            'type' => 'folder',
        ]);

        ActivityLog::record('created', $folder, "Membuat folder: {$folder->name}");

        $redirect = route('admin.drive.index');
        if ($validated['parent_id'] ?? null) {
            $redirect .= '?folder=' . $validated['parent_id'];
        }

        return redirect($redirect)->with('success', "Folder \"{$folder->name}\" berhasil dibuat.");
    }

    /**
     * Upload files.
     */
    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'files' => ['required', 'array'],
            'files.*' => ['required', 'file', 'max:102400'], // 100MB max per file
            'parent_id' => ['nullable', 'exists:drive_files,id'],
        ]);

        $user = $request->user();
        $parentId = $request->get('parent_id');

        // Verify parent belongs to user
        if ($parentId) {
            DriveFile::where('id', $parentId)
                ->where('user_id', $user->id)
                ->where('type', 'folder')
                ->firstOrFail();
        }

        $uploaded = [];

        foreach ($request->file('files') as $file) {
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $mimeType = $file->getMimeType();
            $size = $file->getSize();

            // Store file
            $storagePath = $file->store("drive/{$user->id}", 'local');

            $driveFile = DriveFile::create([
                'user_id' => $user->id,
                'parent_id' => $parentId,
                'name' => $originalName,
                'slug' => Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '-' . Str::random(6),
                'type' => 'file',
                'mime_type' => $mimeType,
                'size' => $size,
                'path' => $storagePath,
                'extension' => strtolower($extension),
            ]);

            $uploaded[] = $driveFile;
        }

        ActivityLog::record('created', null, 'Mengupload ' . count($uploaded) . ' file.');

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' file berhasil diupload.',
            'files' => $uploaded,
        ]);
    }

    /**
     * Download a file.
     */
    public function download(Request $request, DriveFile $driveFile): StreamedResponse
    {
        $user = $request->user();

        // Check ownership or shared access
        if ($driveFile->user_id !== $user->id) {
            $hasAccess = DriveShare::where('drive_file_id', $driveFile->id)
                ->where('shared_with', $user->id)
                ->exists();

            if (! $hasAccess) {
                abort(403, 'Anda tidak memiliki akses ke file ini.');
            }
        }

        if ($driveFile->isFolder()) {
            abort(400, 'Tidak bisa mendownload folder.');
        }

        // Track access
        $this->trackAccess($driveFile);

        return Storage::disk('local')->download($driveFile->path, $driveFile->name);
    }

    /**
     * Rename a file or folder.
     */
    public function rename(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
        ]);

        $driveFile->update([
            'name' => $validated['name'],
            'slug' => Str::slug(pathinfo($validated['name'], PATHINFO_FILENAME)) . '-' . Str::random(6),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Nama berhasil diubah.',
        ]);
    }

    /**
     * Move a file or folder.
     */
    public function move(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'parent_id' => ['nullable', 'exists:drive_files,id'],
        ]);

        $newParentId = $validated['parent_id'] ?? null;

        // Prevent moving folder into itself or its children
        if ($driveFile->isFolder() && $newParentId) {
            $parent = DriveFile::find($newParentId);
            $current = $parent;
            while ($current) {
                if ($current->id === $driveFile->id) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Tidak bisa memindahkan folder ke dalam dirinya sendiri.',
                    ], 422);
                }
                $current = $current->parent;
            }
        }

        $driveFile->update(['parent_id' => $newParentId]);

        return response()->json([
            'success' => true,
            'message' => 'File berhasil dipindahkan.',
        ]);
    }

    /**
     * Toggle star status.
     */
    public function toggleStar(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $driveFile->update(['is_starred' => ! $driveFile->is_starred]);

        return response()->json([
            'success' => true,
            'starred' => $driveFile->is_starred,
            'message' => $driveFile->is_starred ? 'Ditambahkan ke berbintang.' : 'Dihapus dari berbintang.',
        ]);
    }

    /**
     * Duplicate a file.
     */
    public function copy(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        if ($driveFile->isFolder()) {
            return response()->json(['success' => false, 'message' => 'Duplikat folder belum didukung.'], 422);
        }

        // Copy the physical file
        $newPath = null;
        if ($driveFile->path && Storage::disk('local')->exists($driveFile->path)) {
            $extension = pathinfo($driveFile->path, PATHINFO_EXTENSION);
            $newPath = 'drive/' . $user->id . '/' . Str::random(40) . '.' . $extension;
            Storage::disk('local')->copy($driveFile->path, $newPath);
        }

        // Create new record
        $copy = DriveFile::create([
            'user_id' => $user->id,
            'parent_id' => $driveFile->parent_id,
            'name' => 'Salinan ' . $driveFile->name,
            'slug' => Str::slug(pathinfo($driveFile->name, PATHINFO_FILENAME)) . '-copy-' . Str::random(6),
            'type' => 'file',
            'mime_type' => $driveFile->mime_type,
            'size' => $driveFile->size,
            'path' => $newPath,
            'extension' => $driveFile->extension,
        ]);

        return response()->json([
            'success' => true,
            'message' => "File berhasil diduplikat.",
        ]);
    }

    /**
     * Move to trash.
     */
    public function moveToTrash(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $driveFile->moveToTrash();

        return response()->json([
            'success' => true,
            'message' => "\"{$driveFile->name}\" dipindahkan ke sampah.",
        ]);
    }

    /**
     * Restore from trash.
     */
    public function restore(Request $request, DriveFile $driveFile): RedirectResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $driveFile->restoreFromTrash();

        return redirect()->route('admin.drive.trash')->with('success', "\"{$driveFile->name}\" berhasil dipulihkan.");
    }

    /**
     * Permanently delete.
     */
    public function forceDelete(Request $request, DriveFile $driveFile): RedirectResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $name = $driveFile->name;
        $driveFile->permanentDelete();

        ActivityLog::record('deleted', null, "Menghapus permanen: {$name}");

        return redirect()->route('admin.drive.trash')->with('success', "\"{$name}\" berhasil dihapus permanen.");
    }

    /**
     * Empty trash.
     */
    public function emptyTrash(Request $request): RedirectResponse
    {
        $user = $request->user();

        $trashedItems = DriveFile::where('user_id', $user->id)->trashed()->get();

        foreach ($trashedItems as $item) {
            $item->permanentDelete();
        }

        ActivityLog::record('deleted', null, 'Mengosongkan sampah.');

        return redirect()->route('admin.drive.trash')->with('success', 'Sampah berhasil dikosongkan.');
    }

    /**
     * Create share link.
     */
    public function share(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'shared_with' => ['nullable', 'exists:users,id'],
            'permission' => ['required', 'in:view,edit'],
            'type' => ['required', 'in:link,user'],
        ]);

        if ($validated['type'] === 'link') {
            // Create public share link
            $share = DriveShare::create([
                'drive_file_id' => $driveFile->id,
                'shared_by' => $user->id,
                'shared_with' => null,
                'token' => DriveShare::generateToken(),
                'permission' => $validated['permission'],
            ]);

            $shareUrl = route('drive.shared.access', $share->token);

            return response()->json([
                'success' => true,
                'message' => 'Link berbagi berhasil dibuat.',
                'url' => $shareUrl,
                'share' => $share,
            ]);
        }

        // Share with specific user
        $share = DriveShare::updateOrCreate(
            [
                'drive_file_id' => $driveFile->id,
                'shared_with' => $validated['shared_with'],
            ],
            [
                'shared_by' => $user->id,
                'permission' => $validated['permission'],
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'File berhasil dibagikan.',
            'share' => $share,
        ]);
    }

    /**
     * Remove share.
     */
    public function unshare(Request $request, DriveShare $share): JsonResponse
    {
        $user = $request->user();

        if ($share->shared_by !== $user->id) {
            abort(403);
        }

        $share->delete();

        return response()->json([
            'success' => true,
            'message' => 'Berbagi dihapus.',
        ]);
    }

    /**
     * Access shared file via token (public route).
     */
    public function sharedAccess(string $token)
    {
        $share = DriveShare::where('token', $token)
            ->with('file')
            ->firstOrFail();

        if ($share->isExpired()) {
            abort(410, 'Link berbagi sudah kadaluarsa.');
        }

        $file = $share->file;

        if ($file->isFile()) {
            return Storage::disk('local')->download($file->path, $file->name);
        }

        // For folders, show contents
        $items = DriveFile::where('parent_id', $file->id)
            ->notTrashed()
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        return view('admin.drive.shared-access', compact('file', 'items', 'share'));
    }

    /**
     * Get folder tree for move dialog.
     */
    public function folderTree(Request $request): JsonResponse
    {
        $user = $request->user();

        $folders = DriveFile::where('user_id', $user->id)
            ->where('type', 'folder')
            ->notTrashed()
            ->orderBy('name')
            ->get(['id', 'name', 'parent_id']);

        return response()->json($folders);
    }

    /**
     * Get users list for sharing.
     */
    public function users(Request $request): JsonResponse
    {
        $user = $request->user();

        $users = User::where('id', '!=', $user->id)
            ->select('id', 'name', 'email', 'username')
            ->orderBy('name')
            ->get();

        return response()->json($users);
    }

    /**
     * Preview file (for images, PDFs, etc.).
     */
    public function preview(Request $request, DriveFile $driveFile): StreamedResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            $hasAccess = DriveShare::where('drive_file_id', $driveFile->id)
                ->where('shared_with', $user->id)
                ->exists();

            if (! $hasAccess) {
                abort(403);
            }
        }

        if ($driveFile->isFolder()) {
            abort(400);
        }

        return Storage::disk('local')->response($driveFile->path, $driveFile->name, [
            'Content-Type' => $driveFile->mime_type,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // BULK OPERATIONS
    // ═══════════════════════════════════════════════════════════════

    /**
     * Bulk action (move to trash, star, move).
     */
    public function bulkAction(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'exists:drive_files,id'],
            'action' => ['required', 'in:trash,star,unstar,move'],
            'parent_id' => ['nullable', 'integer'],
        ]);

        $user = $request->user();
        $files = DriveFile::whereIn('id', $validated['ids'])
            ->where('user_id', $user->id)
            ->get();

        $count = $files->count();

        switch ($validated['action']) {
            case 'trash':
                foreach ($files as $file) {
                    $file->moveToTrash();
                }
                DriveActivity::log('bulk_deleted', null, $user->id, "Bulk hapus {$count} item.");
                return response()->json(['success' => true, 'message' => "{$count} item dipindahkan ke sampah."]);

            case 'star':
                DriveFile::whereIn('id', $validated['ids'])->where('user_id', $user->id)->update(['is_starred' => true]);
                return response()->json(['success' => true, 'message' => "{$count} item dibintangi."]);

            case 'unstar':
                DriveFile::whereIn('id', $validated['ids'])->where('user_id', $user->id)->update(['is_starred' => false]);
                return response()->json(['success' => true, 'message' => "{$count} item dihapus dari bintang."]);

            case 'move':
                $parentId = $validated['parent_id'] ?? null;
                DriveFile::whereIn('id', $validated['ids'])->where('user_id', $user->id)->update(['parent_id' => $parentId]);
                return response()->json(['success' => true, 'message' => "{$count} item dipindahkan."]);
        }

        return response()->json(['success' => false, 'message' => 'Aksi tidak valid.'], 422);
    }

    /**
     * Bulk download as ZIP.
     */
    public function bulkDownload(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['required', 'integer', 'exists:drive_files,id'],
        ]);

        $user = $request->user();
        $files = DriveFile::whereIn('id', $validated['ids'])
            ->where('user_id', $user->id)
            ->where('type', 'file')
            ->notTrashed()
            ->get();

        if ($files->isEmpty()) {
            return response()->json(['success' => false, 'message' => 'Tidak ada file untuk didownload.'], 422);
        }

        $zipFileName = 'drive-download-' . now()->format('Ymd-His') . '.zip';
        $zipPath = storage_path('app/temp/' . $zipFileName);

        // Ensure temp directory exists
        if (! is_dir(storage_path('app/temp'))) {
            mkdir(storage_path('app/temp'), 0755, true);
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return response()->json(['success' => false, 'message' => 'Gagal membuat file ZIP.'], 500);
        }

        foreach ($files as $file) {
            $filePath = Storage::disk('local')->path($file->path);
            if (file_exists($filePath)) {
                $zip->addFile($filePath, $file->name);
            }
        }

        $zip->close();

        DriveActivity::log('bulk_downloaded', null, $user->id, "Bulk download {$files->count()} file.");

        return response()->download($zipPath, $zipFileName)->deleteFileAfterSend(true);
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE VERSIONING
    // ═══════════════════════════════════════════════════════════════

    /**
     * Upload new version of a file.
     */
    public function uploadVersion(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        if ($driveFile->isFolder()) {
            return response()->json(['success' => false, 'message' => 'Folder tidak bisa di-version.'], 422);
        }

        $request->validate([
            'file' => ['required', 'file', 'max:102400'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        // Save current version as a version record
        $currentVersionNumber = $driveFile->versions()->max('version_number') ?? 0;

        // Archive current file as a version
        DriveVersion::create([
            'drive_file_id' => $driveFile->id,
            'user_id' => $user->id,
            'version_number' => $currentVersionNumber + 1,
            'path' => $driveFile->path,
            'size' => $driveFile->size,
            'mime_type' => $driveFile->mime_type,
            'note' => 'Versi sebelum update',
        ]);

        // Upload new file
        $file = $request->file('file');
        $newPath = $file->store("drive/{$user->id}", 'local');

        // Update the main file record
        $driveFile->update([
            'path' => $newPath,
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'extension' => strtolower($file->getClientOriginalExtension()),
        ]);

        DriveActivity::log('version_created', $driveFile->id, $user->id, "Versi baru diupload.", [
            'version' => $currentVersionNumber + 2,
            'note' => $request->get('note'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Versi baru berhasil diupload.',
        ]);
    }

    /**
     * Get version history of a file.
     */
    public function versions(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $versions = $driveFile->versions()->with('user:id,name')->get()->map(function ($v) {
            return [
                'id' => $v->id,
                'version_number' => $v->version_number,
                'size' => $v->human_size,
                'note' => $v->note,
                'user' => $v->user->name ?? '-',
                'created_at' => $v->created_at->format('d M Y, H:i'),
            ];
        });

        return response()->json([
            'current' => [
                'size' => $driveFile->human_size,
                'updated_at' => $driveFile->updated_at->format('d M Y, H:i'),
            ],
            'versions' => $versions,
        ]);
    }

    /**
     * Restore a specific version.
     */
    public function restoreVersion(Request $request, DriveFile $driveFile, DriveVersion $version): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || $version->drive_file_id !== $driveFile->id) {
            abort(403);
        }

        // Save current as new version before restoring
        $maxVersion = $driveFile->versions()->max('version_number') ?? 0;

        DriveVersion::create([
            'drive_file_id' => $driveFile->id,
            'user_id' => $user->id,
            'version_number' => $maxVersion + 1,
            'path' => $driveFile->path,
            'size' => $driveFile->size,
            'mime_type' => $driveFile->mime_type,
            'note' => 'Sebelum restore ke versi ' . $version->version_number,
        ]);

        // Restore the old version
        $driveFile->update([
            'path' => $version->path,
            'size' => $version->size,
            'mime_type' => $version->mime_type,
        ]);

        DriveActivity::log('version_restored', $driveFile->id, $user->id, "Memulihkan ke versi {$version->version_number}.");

        return response()->json([
            'success' => true,
            'message' => "File dipulihkan ke versi {$version->version_number}.",
        ]);
    }

    /**
     * Download a specific version.
     */
    public function downloadVersion(Request $request, DriveFile $driveFile, DriveVersion $version): StreamedResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || $version->drive_file_id !== $driveFile->id) {
            abort(403);
        }

        $versionName = pathinfo($driveFile->name, PATHINFO_FILENAME) . '_v' . $version->version_number . '.' . $driveFile->extension;

        return Storage::disk('local')->download($version->path, $versionName);
    }

    // ═══════════════════════════════════════════════════════════════
    // ACTIVITY TIMELINE
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get activity timeline for a file.
     */
    public function activity(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $activities = DriveActivity::where('drive_file_id', $driveFile->id)
            ->with('user:id,name')
            ->orderByDesc('created_at')
            ->limit(50)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'action' => $a->action,
                    'action_label' => $a->action_label,
                    'action_icon' => $a->action_icon,
                    'description' => $a->description,
                    'user' => $a->user->name ?? '-',
                    'created_at' => $a->created_at->format('d M Y, H:i'),
                    'time_ago' => $a->created_at->diffForHumans(),
                ];
            });

        return response()->json($activities);
    }

    /**
     * Get recent activity across all user's files.
     */
    public function recentActivity(Request $request): JsonResponse
    {
        $user = $request->user();

        $activities = DriveActivity::where('user_id', $user->id)
            ->with(['user:id,name', 'file:id,name,extension,type'])
            ->orderByDesc('created_at')
            ->limit(30)
            ->get()
            ->map(function ($a) {
                return [
                    'id' => $a->id,
                    'action' => $a->action,
                    'action_label' => $a->action_label,
                    'action_icon' => $a->action_icon,
                    'description' => $a->description,
                    'file_name' => $a->file->name ?? null,
                    'user' => $a->user->name ?? '-',
                    'created_at' => $a->created_at->format('d M Y, H:i'),
                    'time_ago' => $a->created_at->diffForHumans(),
                ];
            });

        return response()->json($activities);
    }

    // ═══════════════════════════════════════════════════════════════
    // GALLERY MODE
    // ═══════════════════════════════════════════════════════════════

    /**
     * Gallery view for a folder (images only).
     */
    public function gallery(Request $request): View
    {
        $user = $request->user();
        $folderId = $request->get('folder');

        $query = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->whereIn('extension', ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg'])
            ->notTrashed();

        if ($folderId) {
            $query->where('parent_id', $folderId);
        }

        $images = $query->orderBy('created_at', 'desc')->get();

        $currentFolder = null;
        if ($folderId) {
            $currentFolder = DriveFile::where('id', $folderId)
                ->where('user_id', $user->id)
                ->first();
        }

        return view('admin.drive.gallery', compact('images', 'currentFolder'));
    }

    // ═══════════════════════════════════════════════════════════════
    // THUMBNAIL
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get or generate thumbnail for a file.
     */
    public function thumbnail(Request $request, DriveFile $driveFile): StreamedResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        // If thumbnail exists, serve it
        if ($driveFile->thumbnail_path && Storage::disk('local')->exists($driveFile->thumbnail_path)) {
            return Storage::disk('local')->response($driveFile->thumbnail_path, null, [
                'Content-Type' => 'image/jpeg',
                'Cache-Control' => 'public, max-age=86400',
            ]);
        }

        // For images, generate thumbnail using GD
        if ($driveFile->isImage() && extension_loaded('gd')) {
            $sourcePath = Storage::disk('local')->path($driveFile->path);

            if (file_exists($sourcePath)) {
                $thumbPath = $this->generateThumbnail($sourcePath, $driveFile);

                if ($thumbPath) {
                    return Storage::disk('local')->response($thumbPath, null, [
                        'Content-Type' => 'image/jpeg',
                        'Cache-Control' => 'public, max-age=86400',
                    ]);
                }
            }
        }

        // Fallback: serve original
        return Storage::disk('local')->response($driveFile->path, $driveFile->name, [
            'Content-Type' => $driveFile->mime_type,
        ]);
    }

    /**
     * Generate thumbnail using GD library.
     */
    private function generateThumbnail(string $sourcePath, DriveFile $driveFile): ?string
    {
        try {
            $imageInfo = getimagesize($sourcePath);
            if (! $imageInfo) {
                return null;
            }

            $source = match ($imageInfo[2]) {
                IMAGETYPE_JPEG => imagecreatefromjpeg($sourcePath),
                IMAGETYPE_PNG => imagecreatefrompng($sourcePath),
                IMAGETYPE_GIF => imagecreatefromgif($sourcePath),
                IMAGETYPE_WEBP => imagecreatefromwebp($sourcePath),
                default => null,
            };

            if (! $source) {
                return null;
            }

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);
            $maxSize = 300;

            if ($origWidth > $origHeight) {
                $newWidth = $maxSize;
                $newHeight = (int) ($origHeight * ($maxSize / $origWidth));
            } else {
                $newHeight = $maxSize;
                $newWidth = (int) ($origWidth * ($maxSize / $origHeight));
            }

            $thumb = imagecreatetruecolor($newWidth, $newHeight);
            imagecopyresampled($thumb, $source, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

            $thumbRelPath = 'drive/thumbnails/' . $driveFile->user_id . '/' . $driveFile->id . '.jpg';
            $thumbFullPath = Storage::disk('local')->path($thumbRelPath);

            $thumbDir = dirname($thumbFullPath);
            if (! is_dir($thumbDir)) {
                mkdir($thumbDir, 0755, true);
            }

            imagejpeg($thumb, $thumbFullPath, 80);
            imagedestroy($source);
            imagedestroy($thumb);

            $driveFile->update(['thumbnail_path' => $thumbRelPath]);

            return $thumbRelPath;
        } catch (\Exception) {
            return null;
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // FOLDER PASSWORD PROTECTION
    // ═══════════════════════════════════════════════════════════════

    /**
     * Set/remove password on a folder.
     */
    public function setFolderPassword(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || ! $driveFile->isFolder()) {
            abort(403);
        }

        $validated = $request->validate([
            'password' => ['nullable', 'string', 'min:4', 'max:100'],
        ]);

        $driveFile->update([
            'folder_password' => $validated['password'] ? bcrypt($validated['password']) : null,
        ]);

        $message = $validated['password'] ? 'Password folder berhasil diset.' : 'Password folder dihapus.';

        return response()->json(['success' => true, 'message' => $message]);
    }

    /**
     * Verify folder password.
     */
    public function verifyFolderPassword(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || ! $driveFile->isFolder()) {
            abort(403);
        }

        $validated = $request->validate([
            'password' => ['required', 'string'],
        ]);

        if (! password_verify($validated['password'], $driveFile->folder_password)) {
            return response()->json(['success' => false, 'message' => 'Password salah.'], 422);
        }

        // Store in session that this folder is unlocked
        session()->put('drive_unlocked_' . $driveFile->id, true);

        return response()->json(['success' => true, 'message' => 'Folder berhasil dibuka.']);
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE COMMENTS/NOTES
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get comments for a file.
     */
    public function comments(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $comments = $driveFile->comments()->with('user:id,name')->get()->map(function ($c) {
            return [
                'id' => $c->id,
                'body' => $c->body,
                'user' => $c->user->name ?? '-',
                'is_mine' => $c->user_id === auth()->id(),
                'created_at' => $c->created_at->format('d M Y, H:i'),
                'time_ago' => $c->created_at->diffForHumans(),
            ];
        });

        return response()->json($comments);
    }

    /**
     * Add a comment to a file.
     */
    public function addComment(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            // Check shared access
            $hasAccess = DriveShare::where('drive_file_id', $driveFile->id)
                ->where('shared_with', $user->id)
                ->where('permission', 'edit')
                ->exists();

            if (! $hasAccess) {
                abort(403);
            }
        }

        $validated = $request->validate([
            'body' => ['required', 'string', 'max:1000'],
        ]);

        $comment = \App\Models\DriveComment::create([
            'drive_file_id' => $driveFile->id,
            'user_id' => $user->id,
            'body' => $validated['body'],
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Komentar ditambahkan.',
            'comment' => [
                'id' => $comment->id,
                'body' => $comment->body,
                'user' => $user->name,
                'is_mine' => true,
                'created_at' => $comment->created_at->format('d M Y, H:i'),
                'time_ago' => 'baru saja',
            ],
        ]);
    }

    /**
     * Delete a comment.
     */
    public function deleteComment(Request $request, DriveFile $driveFile, \App\Models\DriveComment $comment): JsonResponse
    {
        $user = $request->user();

        if ($comment->user_id !== $user->id && $driveFile->user_id !== $user->id) {
            abort(403);
        }

        $comment->delete();

        return response()->json(['success' => true, 'message' => 'Komentar dihapus.']);
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE TAGS/LABELS
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get user's tags.
     */
    public function tags(Request $request): JsonResponse
    {
        $user = $request->user();

        $tags = \App\Models\DriveTag::where('user_id', $user->id)->orderBy('name')->get();

        return response()->json($tags);
    }

    /**
     * Create a new tag.
     */
    public function createTag(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:50'],
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ]);

        $tag = \App\Models\DriveTag::firstOrCreate(
            ['user_id' => $user->id, 'name' => $validated['name']],
            ['color' => $validated['color']]
        );

        return response()->json(['success' => true, 'tag' => $tag]);
    }

    /**
     * Toggle tag on a file.
     */
    public function toggleTag(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'tag_id' => ['required', 'exists:drive_tags,id'],
        ]);

        $tag = \App\Models\DriveTag::where('id', $validated['tag_id'])
            ->where('user_id', $user->id)
            ->firstOrFail();

        $driveFile->tags()->toggle([$tag->id]);

        $attached = $driveFile->tags()->where('drive_tag_id', $tag->id)->exists();

        return response()->json([
            'success' => true,
            'attached' => $attached,
            'message' => $attached ? "Tag \"{$tag->name}\" ditambahkan." : "Tag \"{$tag->name}\" dihapus.",
        ]);
    }

    /**
     * Get tags for a file.
     */
    public function fileTags(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        return response()->json($driveFile->tags);
    }

    // ═══════════════════════════════════════════════════════════════
    // UPLOAD VIA URL
    // ═══════════════════════════════════════════════════════════════

    /**
     * Download file from URL and save to drive.
     */
    public function uploadFromUrl(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'url' => ['required', 'url', 'max:2048'],
            'parent_id' => ['nullable', 'exists:drive_files,id'],
        ]);

        $user = $request->user();
        $url = $validated['url'];

        try {
            // Get file info from URL
            $headers = get_headers($url, true);
            if (! $headers || ! str_contains($headers[0], '200')) {
                return response()->json(['success' => false, 'message' => 'URL tidak bisa diakses.'], 422);
            }

            // Download file
            $tempPath = tempnam(sys_get_temp_dir(), 'drive_');
            $content = file_get_contents($url, false, stream_context_create([
                'http' => ['timeout' => 30],
            ]));

            if ($content === false) {
                return response()->json(['success' => false, 'message' => 'Gagal mendownload file.'], 422);
            }

            file_put_contents($tempPath, $content);

            // Determine filename
            $parsedUrl = parse_url($url);
            $filename = basename($parsedUrl['path'] ?? 'downloaded-file');
            if (! pathinfo($filename, PATHINFO_EXTENSION)) {
                $contentType = $headers['Content-Type'] ?? $headers['content-type'] ?? 'application/octet-stream';
                if (is_array($contentType)) {
                    $contentType = end($contentType);
                }
                $ext = match (true) {
                    str_contains($contentType, 'jpeg') => 'jpg',
                    str_contains($contentType, 'png') => 'png',
                    str_contains($contentType, 'gif') => 'gif',
                    str_contains($contentType, 'pdf') => 'pdf',
                    str_contains($contentType, 'zip') => 'zip',
                    default => 'bin',
                };
                $filename .= '.' . $ext;
            }

            $size = filesize($tempPath);
            $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            $mimeType = mime_content_type($tempPath) ?: 'application/octet-stream';

            // Store to drive storage
            $storagePath = 'drive/' . $user->id . '/' . Str::random(40) . '.' . $extension;
            Storage::disk('local')->put($storagePath, file_get_contents($tempPath));

            // Cleanup temp
            @unlink($tempPath);

            // Create record
            $driveFile = DriveFile::create([
                'user_id' => $user->id,
                'parent_id' => $validated['parent_id'] ?? null,
                'name' => $filename,
                'slug' => Str::slug(pathinfo($filename, PATHINFO_FILENAME)) . '-' . Str::random(6),
                'type' => 'file',
                'mime_type' => $mimeType,
                'size' => $size,
                'path' => $storagePath,
                'extension' => $extension,
            ]);

            DriveActivity::log('uploaded', $driveFile->id, $user->id, "Upload dari URL: {$url}");

            return response()->json([
                'success' => true,
                'message' => "File \"{$filename}\" berhasil didownload dan disimpan.",
                'file' => $driveFile,
            ]);
        } catch (\Exception $e) {
            return response()->json(['success' => false, 'message' => 'Gagal: ' . $e->getMessage()], 500);
        }
    }

    // ═══════════════════════════════════════════════════════════════
    // FOLDER SIZE CALCULATOR
    // ═══════════════════════════════════════════════════════════════

    /**
     * Calculate folder size.
     */
    public function folderSize(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || ! $driveFile->isFolder()) {
            abort(403);
        }

        $size = $this->calculateFolderSize($driveFile->id, $user->id);
        $fileCount = $this->countFolderFiles($driveFile->id, $user->id);

        return response()->json([
            'size' => $size,
            'human_size' => $this->humanSize($size),
            'file_count' => $fileCount,
        ]);
    }

    private function calculateFolderSize(int $folderId, int $userId): int
    {
        $directSize = DriveFile::where('parent_id', $folderId)
            ->where('user_id', $userId)
            ->where('type', 'file')
            ->notTrashed()
            ->sum('size');

        $subfolders = DriveFile::where('parent_id', $folderId)
            ->where('user_id', $userId)
            ->where('type', 'folder')
            ->notTrashed()
            ->pluck('id');

        foreach ($subfolders as $subfolderId) {
            $directSize += $this->calculateFolderSize($subfolderId, $userId);
        }

        return $directSize;
    }

    private function countFolderFiles(int $folderId, int $userId): int
    {
        $count = DriveFile::where('parent_id', $folderId)
            ->where('user_id', $userId)
            ->notTrashed()
            ->count();

        $subfolders = DriveFile::where('parent_id', $folderId)
            ->where('user_id', $userId)
            ->where('type', 'folder')
            ->notTrashed()
            ->pluck('id');

        foreach ($subfolders as $subfolderId) {
            $count += $this->countFolderFiles($subfolderId, $userId);
        }

        return $count;
    }

    private function humanSize(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;
        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }
        return round($bytes, 2) . ' ' . $units[$i];
    }

    // ═══════════════════════════════════════════════════════════════
    // RECENT FILES
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get recently accessed files.
     */
    public function recent(Request $request): View
    {
        $user = $request->user();

        $recentIds = \Illuminate\Support\Facades\DB::table('drive_recent_access')
            ->where('user_id', $user->id)
            ->orderByDesc('accessed_at')
            ->limit(30)
            ->pluck('drive_file_id');

        $items = DriveFile::whereIn('id', $recentIds)
            ->notTrashed()
            ->get()
            ->sortBy(function ($file) use ($recentIds) {
                return array_search($file->id, $recentIds->toArray());
            });

        return view('admin.drive.recent', compact('items'));
    }

    /**
     * Track file access (called when previewing/downloading).
     */
    public function trackAccess(DriveFile $driveFile): void
    {
        \Illuminate\Support\Facades\DB::table('drive_recent_access')->updateOrInsert(
            ['drive_file_id' => $driveFile->id, 'user_id' => auth()->id()],
            ['accessed_at' => now()]
        );
    }

    // ═══════════════════════════════════════════════════════════════
    // FOLDER COLOR/EMOJI
    // ═══════════════════════════════════════════════════════════════

    /**
     * Update folder appearance (color/emoji).
     */
    public function updateFolderAppearance(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id || ! $driveFile->isFolder()) {
            abort(403);
        }

        $validated = $request->validate([
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'emoji' => ['nullable', 'string', 'max:10'],
        ]);

        $driveFile->update([
            'folder_color' => $validated['color'] ?? $driveFile->folder_color,
            'folder_emoji' => $validated['emoji'] ?? $driveFile->folder_emoji,
        ]);

        return response()->json(['success' => true, 'message' => 'Tampilan folder diperbarui.']);
    }

    // ═══════════════════════════════════════════════════════════════
    // TEXT/MARKDOWN EDITOR
    // ═══════════════════════════════════════════════════════════════

    /**
     * Get file content for editing.
     */
    public function getFileContent(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $editableExtensions = ['txt', 'md', 'log', 'json', 'csv', 'xml', 'html', 'css', 'js', 'php', 'py', 'env'];
        if (! in_array($driveFile->extension, $editableExtensions)) {
            return response()->json(['success' => false, 'message' => 'File ini tidak bisa diedit.'], 422);
        }

        $content = Storage::disk('local')->get($driveFile->path);

        return response()->json([
            'success' => true,
            'content' => $content,
            'name' => $driveFile->name,
            'extension' => $driveFile->extension,
        ]);
    }

    /**
     * Save edited file content.
     */
    public function saveFileContent(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'content' => ['required', 'string'],
        ]);

        // Save current as version before overwriting
        $currentVersionNumber = $driveFile->versions()->max('version_number') ?? 0;
        DriveVersion::create([
            'drive_file_id' => $driveFile->id,
            'user_id' => $user->id,
            'version_number' => $currentVersionNumber + 1,
            'path' => $driveFile->path,
            'size' => $driveFile->size,
            'mime_type' => $driveFile->mime_type,
            'note' => 'Sebelum edit di browser',
        ]);

        // Write new content
        Storage::disk('local')->put($driveFile->path, $validated['content']);

        $driveFile->update([
            'size' => strlen($validated['content']),
        ]);

        DriveActivity::log('version_created', $driveFile->id, $user->id, 'File diedit via browser.');

        return response()->json(['success' => true, 'message' => 'File berhasil disimpan.']);
    }

    /**
     * Create a new text file.
     */
    public function createTextFile(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'content' => ['nullable', 'string'],
            'parent_id' => ['nullable', 'exists:drive_files,id'],
        ]);

        $user = $request->user();
        $content = $validated['content'] ?? '';
        $extension = strtolower(pathinfo($validated['name'], PATHINFO_EXTENSION)) ?: 'txt';
        $name = $validated['name'];

        if (! pathinfo($name, PATHINFO_EXTENSION)) {
            $name .= '.txt';
            $extension = 'txt';
        }

        $storagePath = 'drive/' . $user->id . '/' . Str::random(40) . '.' . $extension;
        Storage::disk('local')->put($storagePath, $content);

        $driveFile = DriveFile::create([
            'user_id' => $user->id,
            'parent_id' => $validated['parent_id'] ?? null,
            'name' => $name,
            'slug' => Str::slug(pathinfo($name, PATHINFO_FILENAME)) . '-' . Str::random(6),
            'type' => 'file',
            'mime_type' => 'text/plain',
            'size' => strlen($content),
            'path' => $storagePath,
            'extension' => $extension,
        ]);

        return response()->json([
            'success' => true,
            'message' => "File \"{$name}\" berhasil dibuat.",
            'file' => $driveFile,
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // QR CODE SHARE
    // ═══════════════════════════════════════════════════════════════

    /**
     * Generate QR code SVG for a share link.
     */
    public function qrCode(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        // Find or create a share link
        $share = \App\Models\DriveShare::where('drive_file_id', $driveFile->id)
            ->where('shared_by', $user->id)
            ->whereNotNull('token')
            ->first();

        if (! $share) {
            $share = \App\Models\DriveShare::create([
                'drive_file_id' => $driveFile->id,
                'shared_by' => $user->id,
                'token' => \App\Models\DriveShare::generateToken(),
                'permission' => 'view',
            ]);
        }

        $url = route('drive.shared.access', $share->token);

        // Generate simple QR code as SVG using a basic implementation
        $qrSvg = $this->generateQrSvg($url);

        return response()->json([
            'success' => true,
            'url' => $url,
            'qr_svg' => $qrSvg,
        ]);
    }

    /**
     * Simple QR code SVG generator (uses Google Charts API fallback).
     */
    private function generateQrSvg(string $data): string
    {
        // Return an img tag using Google Charts QR API
        $encoded = urlencode($data);
        return '<img src="https://chart.googleapis.com/chart?chs=250x250&cht=qr&chl=' . $encoded . '&choe=UTF-8" alt="QR Code" style="width:200px;height:200px;">';
    }

    // ═══════════════════════════════════════════════════════════════
    // BATCH RENAME
    // ═══════════════════════════════════════════════════════════════

    /**
     * Batch rename files with pattern.
     */
    public function batchRename(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'exists:drive_files,id'],
            'pattern' => ['required', 'string', 'max:255'],
            'start_number' => ['nullable', 'integer', 'min:0'],
        ]);

        $user = $request->user();
        $pattern = $validated['pattern'];
        $startNumber = $validated['start_number'] ?? 1;

        $files = DriveFile::whereIn('id', $validated['ids'])
            ->where('user_id', $user->id)
            ->orderBy('name')
            ->get();

        $renamed = 0;
        foreach ($files as $index => $file) {
            $number = $startNumber + $index;
            $paddedNumber = str_pad($number, 3, '0', STR_PAD_LEFT);

            $newName = str_replace(
                ['{n}', '{N}', '{name}', '{ext}'],
                [$number, $paddedNumber, pathinfo($file->name, PATHINFO_FILENAME), $file->extension],
                $pattern
            );

            // Ensure extension is preserved for files
            if ($file->isFile() && $file->extension && ! pathinfo($newName, PATHINFO_EXTENSION)) {
                $newName .= '.' . $file->extension;
            }

            $file->update(['name' => $newName]);
            $renamed++;
        }

        return response()->json([
            'success' => true,
            'message' => "{$renamed} file berhasil di-rename.",
        ]);
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE EXPIRY
    // ═══════════════════════════════════════════════════════════════

    /**
     * Set expiry date on a file.
     */
    public function setExpiry(Request $request, DriveFile $driveFile): JsonResponse
    {
        $user = $request->user();

        if ($driveFile->user_id !== $user->id) {
            abort(403);
        }

        $validated = $request->validate([
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $driveFile->update([
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        $message = $validated['expires_at']
            ? 'File akan kadaluarsa pada ' . \Carbon\Carbon::parse($validated['expires_at'])->format('d M Y, H:i') . '.'
            : 'Kadaluarsa dihapus.';

        return response()->json(['success' => true, 'message' => $message]);
    }

    // ═══════════════════════════════════════════════════════════════
    // FILE REQUEST (UPLOAD LINK)
    // ═══════════════════════════════════════════════════════════════

    /**
     * List file requests.
     */
    public function fileRequests(Request $request): JsonResponse
    {
        $user = $request->user();

        $requests = \App\Models\DriveFileRequest::where('user_id', $user->id)
            ->with('folder:id,name')
            ->latest()
            ->get()
            ->map(function ($r) {
                return [
                    'id' => $r->id,
                    'title' => $r->title,
                    'description' => $r->description,
                    'folder_name' => $r->folder->name ?? 'Root',
                    'url' => $r->getUrl(),
                    'is_active' => $r->is_active,
                    'is_expired' => $r->isExpired(),
                    'expires_at' => $r->expires_at?->format('d M Y'),
                    'created_at' => $r->created_at->format('d M Y'),
                ];
            });

        return response()->json($requests);
    }

    /**
     * Create a file request.
     */
    public function createFileRequest(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'folder_id' => ['nullable', 'exists:drive_files,id'],
            'max_files' => ['nullable', 'integer', 'min:1', 'max:100'],
            'max_file_size' => ['nullable', 'integer', 'min:1024', 'max:102400'],
            'expires_at' => ['nullable', 'date', 'after:now'],
        ]);

        $user = $request->user();

        $fileRequest = \App\Models\DriveFileRequest::create([
            'user_id' => $user->id,
            'folder_id' => $validated['folder_id'] ?? null,
            'token' => \App\Models\DriveFileRequest::generateToken(),
            'title' => $validated['title'],
            'description' => $validated['description'] ?? null,
            'max_files' => $validated['max_files'] ?? 10,
            'max_file_size' => $validated['max_file_size'] ?? 51200,
            'expires_at' => $validated['expires_at'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'File request berhasil dibuat.',
            'url' => $fileRequest->getUrl(),
            'request' => $fileRequest,
        ]);
    }

    /**
     * Delete a file request.
     */
    public function deleteFileRequest(Request $request, \App\Models\DriveFileRequest $fileRequest): JsonResponse
    {
        $user = $request->user();

        if ($fileRequest->user_id !== $user->id) {
            abort(403);
        }

        $fileRequest->delete();

        return response()->json(['success' => true, 'message' => 'File request dihapus.']);
    }

    /**
     * Show file request upload page (public, no auth).
     */
    public function showFileRequest(string $token)
    {
        $fileRequest = \App\Models\DriveFileRequest::where('token', $token)->firstOrFail();

        if (! $fileRequest->isAvailable()) {
            abort(410, 'Link upload ini sudah tidak aktif atau kadaluarsa.');
        }

        return view('admin.drive.file-request', compact('fileRequest'));
    }

    /**
     * Handle file request upload (public, no auth).
     */
    public function handleFileRequestUpload(Request $request, string $token): JsonResponse
    {
        $fileRequest = \App\Models\DriveFileRequest::where('token', $token)->firstOrFail();

        if (! $fileRequest->isAvailable()) {
            return response()->json(['success' => false, 'message' => 'Link sudah tidak aktif.'], 410);
        }

        $request->validate([
            'files' => ['required', 'array', 'max:' . $fileRequest->max_files],
            'files.*' => ['required', 'file', 'max:' . $fileRequest->max_file_size],
        ]);

        $uploaded = [];
        $userId = $fileRequest->user_id;
        $parentId = $fileRequest->folder_id;

        foreach ($request->file('files') as $file) {
            $originalName = $file->getClientOriginalName();
            $extension = $file->getClientOriginalExtension();
            $storagePath = $file->store("drive/{$userId}", 'local');

            $driveFile = DriveFile::create([
                'user_id' => $userId,
                'parent_id' => $parentId,
                'name' => $originalName,
                'slug' => Str::slug(pathinfo($originalName, PATHINFO_FILENAME)) . '-' . Str::random(6),
                'type' => 'file',
                'mime_type' => $file->getMimeType(),
                'size' => $file->getSize(),
                'path' => $storagePath,
                'extension' => strtolower($extension),
            ]);

            $uploaded[] = $driveFile;
        }

        DriveActivity::log('uploaded', null, $userId, 'File diterima via file request: ' . $fileRequest->title);

        return response()->json([
            'success' => true,
            'message' => count($uploaded) . ' file berhasil diupload. Terima kasih!',
        ]);
    }
}
