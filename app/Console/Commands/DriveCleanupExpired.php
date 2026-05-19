<?php

namespace App\Console\Commands;

use App\Models\DriveFile;
use Illuminate\Console\Command;

class DriveCleanupExpired extends Command
{
    protected $signature = 'drive:cleanup-expired';

    protected $description = 'Permanently delete files that have passed their expiry date';

    public function handle(): int
    {
        $items = DriveFile::whereNotNull('expires_at')
            ->where('expires_at', '<=', now())
            ->where('is_trashed', false)
            ->get();

        if ($items->isEmpty()) {
            $this->info('No expired files found.');
            return self::SUCCESS;
        }

        $count = $items->count();
        $this->info("Found {$count} expired files. Deleting...");

        foreach ($items as $item) {
            $item->permanentDelete();
        }

        $this->info("Successfully deleted {$count} expired files.");

        return self::SUCCESS;
    }
}
