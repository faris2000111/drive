<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DriveFile;
use App\Models\DriveShare;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DriveAdminController extends Controller
{
    /**
     * Drive admin overview/dashboard.
     */
    public function index(): View
    {
        // Global stats
        $stats = [
            'total_files' => DriveFile::where('type', 'file')->notTrashed()->count(),
            'total_folders' => DriveFile::where('type', 'folder')->notTrashed()->count(),
            'total_storage' => DriveFile::where('type', 'file')->notTrashed()->sum('size'),
            'total_shares' => DriveShare::count(),
            'total_trashed' => DriveFile::trashed()->count(),
            'total_users' => User::whereHas('driveFiles')->count(),
        ];

        // Storage per user (top 10)
        $usagePerUser = User::select('users.id', 'users.name', 'users.username', 'users.email')
            ->selectRaw('COALESCE(SUM(drive_files.size), 0) as total_size')
            ->selectRaw('COUNT(drive_files.id) as file_count')
            ->leftJoin('drive_files', function ($join) {
                $join->on('users.id', '=', 'drive_files.user_id')
                    ->where('drive_files.type', '=', 'file')
                    ->where('drive_files.is_trashed', '=', false);
            })
            ->groupBy('users.id', 'users.name', 'users.username', 'users.email')
            ->orderByDesc('total_size')
            ->limit(10)
            ->get();

        // Recent uploads (last 15)
        $recentFiles = DriveFile::where('type', 'file')
            ->notTrashed()
            ->with('user')
            ->latest()
            ->limit(15)
            ->get();

        // File type distribution
        $typeDistribution = DriveFile::where('type', 'file')
            ->notTrashed()
            ->select('extension')
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('SUM(size) as total_size')
            ->groupBy('extension')
            ->orderByDesc('total_size')
            ->limit(10)
            ->get();

        // Daily upload stats (last 30 days)
        $dailyUploads = DriveFile::where('type', 'file')
            ->where('created_at', '>=', now()->subDays(30))
            ->select(DB::raw('DATE(created_at) as date'))
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('SUM(size) as total_size')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return view('admin.drive-admin.index', compact(
            'stats',
            'usagePerUser',
            'recentFiles',
            'typeDistribution',
            'dailyUploads'
        ));
    }

    /**
     * Browse files of a specific user.
     */
    public function userFiles(Request $request, User $user): View
    {
        $folderId = $request->get('folder');
        $currentFolder = null;
        $breadcrumbs = [];

        if ($folderId) {
            $currentFolder = DriveFile::where('id', $folderId)
                ->where('user_id', $user->id)
                ->where('type', 'folder')
                ->firstOrFail();

            $breadcrumbs = $currentFolder->getBreadcrumbs();
        }

        $items = DriveFile::where('user_id', $user->id)
            ->inFolder($folderId)
            ->notTrashed()
            ->orderByRaw("CASE WHEN type = 'folder' THEN 0 ELSE 1 END")
            ->orderBy('name')
            ->get();

        $userStorage = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->notTrashed()
            ->sum('size');

        return view('admin.drive-admin.user-files', compact(
            'user',
            'items',
            'currentFolder',
            'breadcrumbs',
            'userStorage'
        ));
    }

    /**
     * Delete a file as admin (force delete).
     */
    public function deleteFile(Request $request, DriveFile $driveFile): JsonResponse
    {
        $name = $driveFile->name;
        $driveFile->permanentDelete();

        return response()->json([
            'success' => true,
            'message' => "\"{$name}\" berhasil dihapus.",
        ]);
    }

    /**
     * Get storage stats as JSON (for charts).
     */
    public function stats(): JsonResponse
    {
        $dailyUploads = DriveFile::where('type', 'file')
            ->where('created_at', '>=', now()->subDays(30))
            ->select(DB::raw('DATE(created_at) as date'))
            ->selectRaw('COUNT(*) as count')
            ->selectRaw('SUM(size) as total_size')
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        return response()->json($dailyUploads);
    }
}
