<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class DriveFileRequest extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_active' => 'boolean',
        'max_files' => 'integer',
        'max_file_size' => 'integer',
        'expires_at' => 'datetime',
    ];

    // ─── Relationships ───

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function folder(): BelongsTo
    {
        return $this->belongsTo(DriveFile::class, 'folder_id');
    }

    // ─── Helpers ───

    public static function generateToken(): string
    {
        do {
            $token = Str::random(24);
        } while (self::where('token', $token)->exists());

        return $token;
    }

    public function isExpired(): bool
    {
        return $this->expires_at && $this->expires_at->isPast();
    }

    public function isAvailable(): bool
    {
        return $this->is_active && ! $this->isExpired();
    }

    public function getUrl(): string
    {
        return route('drive.file-request.show', $this->token);
    }
}
