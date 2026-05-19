<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DriveActivity extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'metadata' => 'array',
    ];

    // ─── Relationships ───

    public function file(): BelongsTo
    {
        return $this->belongsTo(DriveFile::class, 'drive_file_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ─── Helpers ───

    public function getActionLabelAttribute(): string
    {
        return match ($this->action) {
            'uploaded' => 'Mengupload',
            'downloaded' => 'Mendownload',
            'shared' => 'Membagikan',
            'unshared' => 'Menghapus berbagi',
            'renamed' => 'Merename',
            'moved' => 'Memindahkan',
            'trashed' => 'Menghapus',
            'restored' => 'Memulihkan',
            'starred' => 'Membintangi',
            'unstarred' => 'Menghapus bintang',
            'version_created' => 'Membuat versi baru',
            'version_restored' => 'Memulihkan versi',
            'duplicated' => 'Menduplikat',
            'folder_created' => 'Membuat folder',
            'bulk_downloaded' => 'Bulk download',
            'bulk_deleted' => 'Bulk hapus',
            default => ucfirst($this->action ?? '—'),
        };
    }

    public function getActionIconAttribute(): string
    {
        return match ($this->action) {
            'uploaded' => 'fa-cloud-arrow-up text-primary',
            'downloaded' => 'fa-download text-success',
            'shared' => 'fa-share-nodes text-info',
            'unshared' => 'fa-share-nodes text-muted',
            'renamed' => 'fa-pen text-warning',
            'moved' => 'fa-up-down-left-right text-secondary',
            'trashed' => 'fa-trash text-danger',
            'restored' => 'fa-rotate-left text-success',
            'starred' => 'fa-star text-warning',
            'unstarred' => 'fa-star text-muted',
            'version_created' => 'fa-code-branch text-info',
            'version_restored' => 'fa-clock-rotate-left text-primary',
            'duplicated' => 'fa-copy text-secondary',
            'folder_created' => 'fa-folder-plus text-warning',
            'bulk_downloaded' => 'fa-file-zipper text-success',
            'bulk_deleted' => 'fa-trash text-danger',
            default => 'fa-circle text-muted',
        };
    }

    // ─── Static helper ───

    public static function log(string $action, ?int $fileId, ?int $userId = null, ?string $description = null, array $metadata = []): static
    {
        return static::create([
            'drive_file_id' => $fileId,
            'user_id' => $userId ?? auth()->id(),
            'action' => $action,
            'description' => $description,
            'metadata' => $metadata ?: null,
        ]);
    }
}
