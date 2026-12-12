<?php

namespace App\Console\Commands;

use App\Models\DriveFile;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class DriveCleanupExpired extends Command
{
    protected $signature = 'drive:cleanup-expired';

    protected $description = 'Permanently delete expired files and stale incomplete upload chunks';

    public function handle(): int
    {
        $items = DriveFile::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->where('is_trashed', false)
            ->get();

        if ($items->isEmpty()) {
            $this->info('No expired files found.');
        } else {
            $count = $items->count();
            $this->info("Found {$count} expired files. Deleting...");

            foreach ($items as $item) {
                $item->permanentDelete();
            }

            $this->info("Successfully deleted {$count} expired files.");
        }

        // Clean up stale incomplete upload chunks older than 24 hours
        $chunkDir = Storage::disk('local')->path('drive/_chunks');
        $removedChunks = 0;
        if (is_dir($chunkDir)) {
            $cutoff = time() - 86400;
            foreach (glob($chunkDir . DIRECTORY_SEPARATOR . '*.part') ?: [] as $file) {
                if (is_file($file) && @filemtime($file) < $cutoff) {
                    if (@unlink($file)) {
                        $removedChunks++;
                    }
                }
            }
        }
        if ($removedChunks > 0) {
            $this->info("Cleaned up {$removedChunks} stale upload chunk(s).");
        }

        return self::SUCCESS;
    }
}
