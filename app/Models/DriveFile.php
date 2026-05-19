<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class DriveFile extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_starred' => 'boolean',
        'is_trashed' => 'boolean',
        'size' => 'integer',
        'trashed_at' => 'datetime',
        'expires_at' => 'datetime',
    ];

    // ─── Relationships ───

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    public function shares(): HasMany
    {
        return $this->hasMany(DriveShare::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DriveVersion::class)->orderByDesc('version_number');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(DriveActivity::class)->orderByDesc('created_at');
    }

    public function tags(): \Illuminate\Database\Eloquent\Relations\BelongsToMany
    {
        return $this->belongsToMany(DriveTag::class, 'drive_file_tag');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(DriveComment::class)->orderByDesc('created_at');
    }

    // ─── Scopes ───

    public function scopeNotTrashed($query)
    {
        return $query->where('is_trashed', false);
    }

    public function scopeTrashed($query)
    {
        return $query->where('is_trashed', true);
    }

    public function scopeStarred($query)
    {
        return $query->where('is_starred', true);
    }

    public function scopeFolders($query)
    {
        return $query->where('type', 'folder');
    }

    public function scopeFiles($query)
    {
        return $query->where('type', 'file');
    }

    public function scopeInFolder($query, ?int $parentId)
    {
        return $query->where('parent_id', $parentId);
    }

    // ─── Helpers ───

    public function isFolder(): bool
    {
        return $this->type === 'folder';
    }

    public function isFile(): bool
    {
        return $this->type === 'file';
    }

    /**
     * Get human-readable file size.
     */
    public function getHumanSizeAttribute(): string
    {
        if ($this->isFolder()) {
            return '—';
        }

        $bytes = $this->size;
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        $i = 0;

        while ($bytes >= 1024 && $i < count($units) - 1) {
            $bytes /= 1024;
            $i++;
        }

        return round($bytes, 2) . ' ' . $units[$i];
    }

    /**
     * Get icon class based on file type/extension.
     */
    public function getIconAttribute(): string
    {
        if ($this->isFolder()) {
            return 'fa-folder';
        }

        return match ($this->extension) {
            'pdf' => 'fa-file-pdf',
            'doc', 'docx' => 'fa-file-word',
            'xls', 'xlsx' => 'fa-file-excel',
            'ppt', 'pptx' => 'fa-file-powerpoint',
            'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp' => 'fa-file-image',
            'mp4', 'avi', 'mov', 'mkv' => 'fa-file-video',
            'mp3', 'wav', 'ogg', 'flac' => 'fa-file-audio',
            'zip', 'rar', '7z', 'tar', 'gz' => 'fa-file-zipper',
            'html', 'css', 'js', 'php', 'py', 'json' => 'fa-file-code',
            'txt', 'md', 'log' => 'fa-file-lines',
            default => 'fa-file',
        };
    }

    /**
     * Get icon color class based on file type.
     */
    public function getIconColorAttribute(): string
    {
        if ($this->isFolder()) {
            return 'text-warning';
        }

        return match ($this->extension) {
            'pdf' => 'text-danger',
            'doc', 'docx' => 'text-primary',
            'xls', 'xlsx' => 'text-success',
            'ppt', 'pptx' => 'text-warning',
            'jpg', 'jpeg', 'png', 'gif', 'svg', 'webp' => 'text-info',
            'mp4', 'avi', 'mov', 'mkv' => 'text-purple',
            'zip', 'rar', '7z', 'tar', 'gz' => 'text-secondary',
            default => 'text-muted',
        };
    }

    /**
     * Get breadcrumb path from root to this item.
     */
    public function getBreadcrumbs(): array
    {
        $breadcrumbs = [];
        $current = $this;

        while ($current) {
            array_unshift($breadcrumbs, $current);
            $current = $current->parent;
        }

        return $breadcrumbs;
    }

    /**
     * Calculate total folder size recursively.
     */
    public function calculateSize(): int
    {
        if ($this->isFile()) {
            return $this->size;
        }

        return $this->children->sum(fn ($child) => $child->calculateSize());
    }

    /**
     * Move to trash.
     */
    public function moveToTrash(): void
    {
        $this->update([
            'is_trashed' => true,
            'trashed_at' => now(),
        ]);

        // Also trash children if folder
        if ($this->isFolder()) {
            $this->children()->update([
                'is_trashed' => true,
                'trashed_at' => now(),
            ]);
        }
    }

    /**
     * Restore from trash.
     */
    public function restoreFromTrash(): void
    {
        $this->update([
            'is_trashed' => false,
            'trashed_at' => null,
        ]);

        // Also restore children if folder
        if ($this->isFolder()) {
            $this->children()->update([
                'is_trashed' => false,
                'trashed_at' => null,
            ]);
        }
    }

    /**
     * Permanently delete file and its storage.
     */
    public function permanentDelete(): void
    {
        if ($this->isFile() && $this->path) {
            Storage::disk('local')->delete($this->path);
        }

        // Delete thumbnail
        if ($this->thumbnail_path) {
            Storage::disk('local')->delete($this->thumbnail_path);
        }

        // Delete all versions
        if ($this->isFile()) {
            foreach ($this->versions as $version) {
                $version->deleteStorage();
                $version->delete();
            }
        }

        if ($this->isFolder()) {
            foreach ($this->children as $child) {
                $child->permanentDelete();
            }
        }

        $this->delete();
    }

    /**
     * Check if file is an image.
     */
    public function isImage(): bool
    {
        return in_array($this->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg']);
    }

    /**
     * Check if file is previewable media.
     */
    public function isMedia(): bool
    {
        return in_array($this->extension, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'svg', 'mp4', 'webm', 'mp3', 'wav', 'ogg', 'pdf']);
    }

    /**
     * Check if folder is password protected.
     */
    public function isPasswordProtected(): bool
    {
        return $this->isFolder() && ! empty($this->folder_password);
    }
}
