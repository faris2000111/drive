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

        // Clean up stale incomplete upload chunks (files & directories) older than 24 hours
        $chunkDir = Storage::disk('local')->path('drive/_chunks');
        $removedChunks = 0;
        if (is_dir($chunkDir)) {
            $cutoff = time() - 86400;
            foreach (scandir($chunkDir) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $path = $chunkDir . DIRECTORY_SEPARATOR . $entry;
                if (@filemtime($path) < $cutoff) {
                    if (is_dir($path)) {
                        foreach (scandir($path) ?: [] as $sub) {
                            if ($sub !== '.' && $sub !== '..') {
                                @unlink($path . DIRECTORY_SEPARATOR . $sub);
                            }
                        }
                        if (@rmdir($path)) {
                            $removedChunks++;
                        }
                    } elseif (@unlink($path)) {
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
