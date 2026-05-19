<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\DriveActivity;
use App\Models\DriveFile;
use App\Models\DriveShare;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $user = auth()->user();

        // Drive stats for current user
        $myFiles = DriveFile::where('user_id', $user->id)->where('type', 'file')->notTrashed()->count();
        $myFolders = DriveFile::where('user_id', $user->id)->where('type', 'folder')->notTrashed()->count();
        $myStorage = DriveFile::where('user_id', $user->id)->where('type', 'file')->notTrashed()->sum('size');
        $myShares = DriveShare::where('shared_by', $user->id)->count();
        $myTrashed = DriveFile::where('user_id', $user->id)->trashed()->count();

        // Storage limit
        $maxStorage = (int) ($user->role?->is_superadmin
            ? (\App\Models\SiteSetting::first()?->drive_max_storage ?? 5368709120)
            : (\App\Models\SiteSetting::first()?->drive_max_storage ?? 5368709120));
        $storagePercentage = $maxStorage > 0 ? min(100, round(($myStorage / $maxStorage) * 100, 1)) : 0;

        // Recent uploads (my files)
        $recentFiles = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->notTrashed()
            ->latest()
            ->limit(5)
            ->get();

        // Upload stats last 7 days
        $weeklyUploads = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->where('created_at', '>=', now()->subDays(7))
            ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'), DB::raw('SUM(size) as total_size'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // File type breakdown
        $typeBreakdown = DriveFile::where('user_id', $user->id)
            ->where('type', 'file')
            ->notTrashed()
            ->select('extension', DB::raw('COUNT(*) as count'), DB::raw('SUM(size) as total_size'))
            ->groupBy('extension')
            ->orderByDesc('total_size')
            ->limit(6)
            ->get();

        // Recent activity
        $recentActivity = ActivityLog::query()
            ->with(['user'])
            ->latest()
            ->limit(8)
            ->get();

        // Drive activity
        $driveActivity = DriveActivity::where('user_id', $user->id)
            ->with('file:id,name,type,extension')
            ->latest()
            ->limit(6)
            ->get();

        // Global stats (for superadmin)
        $globalStats = null;
        if ($user->isSuperAdmin()) {
            $globalStats = [
                'total_users' => User::count(),
                'total_files' => DriveFile::where('type', 'file')->notTrashed()->count(),
                'total_storage' => DriveFile::where('type', 'file')->notTrashed()->sum('size'),
                'active_shares' => DriveShare::count(),
            ];
        }

        return view('admin.dashboard.index', compact(
            'myFiles',
            'myFolders',
            'myStorage',
            'myShares',
            'myTrashed',
            'maxStorage',
            'storagePercentage',
            'recentFiles',
            'weeklyUploads',
            'typeBreakdown',
            'recentActivity',
            'driveActivity',
            'globalStats'
        ));
    }
}
