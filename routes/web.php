<?php

use App\Http\Controllers\Admin\AdminMenuController;
use App\Http\Controllers\Admin\BackupController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\DriveAdminController;
use App\Http\Controllers\Admin\DriveController;
use App\Http\Controllers\Admin\ImpersonateController;
use App\Http\Controllers\Admin\PasswordController;
use App\Http\Controllers\Admin\ProfileController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\SearchController;
use App\Http\Controllers\Admin\SectionController;
use App\Http\Controllers\Admin\SiteSettingController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Auth\LoginController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return view('welcome');
});

// ─── Auth ───
Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

// ─── Admin Panel ───
Route::prefix('admin')->middleware(['auth', 'maintenance', 'menu.access'])->name('admin.')->group(function () {

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::redirect('/', 'admin/dashboard');

    // Settings
    Route::get('/settings', [SiteSettingController::class, 'edit'])->name('settings.edit');
    Route::put('/settings', [SiteSettingController::class, 'update'])->name('settings.update');

    // Password
    Route::get('/password', [PasswordController::class, 'edit'])->name('password.edit');
    Route::put('/password', [PasswordController::class, 'update'])->name('password.update');

    // Menu Manager
    Route::resource('menus', AdminMenuController::class)->except(['show']);
    Route::post('/menus/reorder', [AdminMenuController::class, 'reorder'])->name('menus.reorder');
    Route::get('/menus/routes/list', [AdminMenuController::class, 'routes'])->name('menus.routes');

    // Section Manager
    Route::resource('sections', SectionController::class)->except(['show']);
    Route::post('/sections/reorder', [SectionController::class, 'reorder'])->name('sections.reorder');

    // Role Manager
    Route::resource('roles', RoleController::class)->except(['show']);

    // User Manager
    Route::resource('users', UserController::class)->except(['show']);

    // Profile
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile', [ProfileController::class, 'update'])->name('profile.update');

    // Backup
    Route::get('/backup/download', [BackupController::class, 'download'])->name('backup.download');

    // Impersonate
    Route::post('/impersonate/{user}', [ImpersonateController::class, 'start'])->name('impersonate.start');
    Route::post('/impersonate-stop', [ImpersonateController::class, 'stop'])->name('impersonate.stop');

    // Global Search
    Route::get('/search', [SearchController::class, 'search'])->name('search');

    // Drive (File Manager)
    Route::prefix('drive')->name('drive.')->group(function () {
        // Admin monitoring (superadmin only)
        Route::prefix('admin-panel')->name('admin-panel.')->group(function () {
            Route::get('/', [DriveAdminController::class, 'index'])->name('index');
            Route::get('/user/{user}', [DriveAdminController::class, 'userFiles'])->name('user-files');
            Route::delete('/file/{driveFile}', [DriveAdminController::class, 'deleteFile'])->name('delete-file');
            Route::get('/stats', [DriveAdminController::class, 'stats'])->name('stats');
        });

        Route::get('/', [DriveController::class, 'index'])->name('index');
        Route::get('/starred', [DriveController::class, 'starred'])->name('starred');
        Route::get('/shared', [DriveController::class, 'shared'])->name('shared');
        Route::get('/trash', [DriveController::class, 'trash'])->name('trash');
        Route::get('/recent', [DriveController::class, 'recent'])->name('recent');

        Route::post('/folder', [DriveController::class, 'createFolder'])->name('folder.create');
        Route::post('/upload', [DriveController::class, 'upload'])->name('upload');
        Route::post('/upload-chunk', [DriveController::class, 'uploadChunk'])->name('upload-chunk');
        Route::post('/upload-chunk/complete', [DriveController::class, 'completeUploadChunk'])->name('upload-chunk.complete');
        Route::post('/upload-chunk/cancel', [DriveController::class, 'cancelUploadChunk'])->name('upload-chunk.cancel');
        Route::post('/upload-url', [DriveController::class, 'uploadFromUrl'])->name('upload-url');
        Route::get('/folders/tree', [DriveController::class, 'folderTree'])->name('folders.tree');
        Route::get('/users/list', [DriveController::class, 'users'])->name('users.list');
        Route::get('/gallery', [DriveController::class, 'gallery'])->name('gallery');
        Route::get('/activity', [DriveController::class, 'recentActivity'])->name('activity');
        Route::post('/bulk-action', [DriveController::class, 'bulkAction'])->name('bulk-action');
        Route::post('/bulk-download', [DriveController::class, 'bulkDownload'])->name('bulk-download');
        Route::delete('/trash/empty', [DriveController::class, 'emptyTrash'])->name('trash.empty');
        Route::delete('/share/{share}', [DriveController::class, 'unshare'])->name('unshare');
        Route::get('/tags', [DriveController::class, 'tags'])->name('tags');
        Route::post('/tags', [DriveController::class, 'createTag'])->name('tags.create');
        Route::post('/batch-rename', [DriveController::class, 'batchRename'])->name('batch-rename');
        Route::post('/create-text-file', [DriveController::class, 'createTextFile'])->name('create-text-file');
        Route::get('/file-requests', [DriveController::class, 'fileRequests'])->name('file-requests');
        Route::post('/file-requests', [DriveController::class, 'createFileRequest'])->name('file-requests.create');
        Route::delete('/file-requests/{fileRequest}', [DriveController::class, 'deleteFileRequest'])->name('file-requests.delete');

        Route::get('/{driveFile}/download', [DriveController::class, 'download'])->name('download');
        Route::get('/{driveFile}/preview', [DriveController::class, 'preview'])->name('preview');
        Route::post('/{driveFile}/rename', [DriveController::class, 'rename'])->name('rename');
        Route::post('/{driveFile}/move', [DriveController::class, 'move'])->name('move');
        Route::post('/{driveFile}/star', [DriveController::class, 'toggleStar'])->name('star');
        Route::post('/{driveFile}/copy', [DriveController::class, 'copy'])->name('copy');
        Route::post('/{driveFile}/trash', [DriveController::class, 'moveToTrash'])->name('trash.move');
        Route::post('/{driveFile}/restore', [DriveController::class, 'restore'])->name('restore');
        Route::delete('/{driveFile}/force-delete', [DriveController::class, 'forceDelete'])->name('force-delete');
        Route::post('/{driveFile}/share', [DriveController::class, 'share'])->name('share');
        Route::get('/{driveFile}/share-link', [DriveController::class, 'getShareLink'])->name('share-link');
        Route::get('/{driveFile}/versions', [DriveController::class, 'versions'])->name('versions');
        Route::post('/{driveFile}/versions/upload', [DriveController::class, 'uploadVersion'])->name('versions.upload');
        Route::post('/{driveFile}/versions/upload-chunk', [DriveController::class, 'uploadVersionChunk'])->name('versions.upload-chunk');
        Route::post('/{driveFile}/versions/upload-chunk/complete', [DriveController::class, 'completeVersionUploadChunk'])->name('versions.upload-chunk.complete');
        Route::post('/{driveFile}/versions/{version}/restore', [DriveController::class, 'restoreVersion'])->name('versions.restore');
        Route::get('/{driveFile}/versions/{version}/download', [DriveController::class, 'downloadVersion'])->name('versions.download');
        Route::get('/{driveFile}/activity', [DriveController::class, 'activity'])->name('file.activity');
        Route::get('/{driveFile}/thumbnail', [DriveController::class, 'thumbnail'])->name('thumbnail');
        Route::post('/{driveFile}/folder-password', [DriveController::class, 'setFolderPassword'])->name('folder-password');
        Route::post('/{driveFile}/verify-password', [DriveController::class, 'verifyFolderPassword'])->name('verify-password');
        Route::get('/{driveFile}/comments', [DriveController::class, 'comments'])->name('comments');
        Route::post('/{driveFile}/comments', [DriveController::class, 'addComment'])->name('comments.add');
        Route::delete('/{driveFile}/comments/{comment}', [DriveController::class, 'deleteComment'])->name('comments.delete');
        Route::post('/{driveFile}/tags', [DriveController::class, 'toggleTag'])->name('tags.toggle');
        Route::get('/{driveFile}/tags', [DriveController::class, 'fileTags'])->name('file.tags');
        Route::get('/{driveFile}/folder-size', [DriveController::class, 'folderSize'])->name('folder-size');
        Route::post('/{driveFile}/folder-appearance', [DriveController::class, 'updateFolderAppearance'])->name('folder-appearance');
        Route::get('/{driveFile}/content', [DriveController::class, 'getFileContent'])->name('content');
        Route::put('/{driveFile}/content', [DriveController::class, 'saveFileContent'])->name('content.save');
        Route::get('/{driveFile}/qr-code', [DriveController::class, 'qrCode'])->name('qr-code');
        Route::post('/{driveFile}/expiry', [DriveController::class, 'setExpiry'])->name('expiry');
    });
});

// Public shared file access (no auth required)
Route::get('/shared/{token}', [DriveController::class, 'sharedAccess'])->name('drive.shared.access');
Route::get('/shared/{token}/stream/{fileId?}', [DriveController::class, 'sharedStream'])->name('drive.shared.stream');
Route::get('/shared/{token}/download/{fileId?}', [DriveController::class, 'sharedDownload'])->name('drive.shared.download');

// Public file request (no auth required)
Route::get('/upload-request/{token}', [DriveController::class, 'showFileRequest'])->name('drive.file-request.show');
Route::post('/upload-request/{token}', [DriveController::class, 'handleFileRequestUpload'])->name('drive.file-request.upload');
Route::post('/upload-request/{token}/chunk', [DriveController::class, 'handleFileRequestUploadChunk'])->name('drive.file-request.upload-chunk');
Route::post('/upload-request/{token}/chunk/complete', [DriveController::class, 'completeFileRequestUploadChunk'])->name('drive.file-request.upload-chunk.complete');
Route::post('/upload-request/{token}/chunk/cancel', [DriveController::class, 'cancelFileRequestUploadChunk'])->name('drive.file-request.upload-chunk.cancel');
