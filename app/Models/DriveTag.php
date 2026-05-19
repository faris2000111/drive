<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class DriveTag extends Model
{
    protected $guarded = ['id'];

    // ─── Relationships ───

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function files(): BelongsToMany
    {
        return $this->belongsToMany(DriveFile::class, 'drive_file_tag');
    }

    // ─── Default Colors ───

    public static function defaultColors(): array
    {
        return [
            '#ef4444' => 'Merah',
            '#f59e0b' => 'Kuning',
            '#10b981' => 'Hijau',
            '#3b82f6' => 'Biru',
            '#8b5cf6' => 'Ungu',
            '#ec4899' => 'Pink',
            '#6b7280' => 'Abu-abu',
            '#f97316' => 'Oranye',
        ];
    }
}
