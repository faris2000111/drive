<?php

namespace App\Console\Commands;

use App\Models\DriveFile;
use Illuminate\Console\Command;

class DriveCleanupTrash extends Command
{
    protected $signature = 'drive:cleanup-trash {--days=30 : Days after which trashed files are permanently deleted}';

    protected $description = 'Permanently delete files that have been in trash for more than X days';

    public function handle(): int
    {
        $days = (int) $this->option('days');
        $cutoff = now()->subDays($days);

        $items = DriveFile::trashed()
            ->where('trashed_at', '<=', $cutoff)
            ->get();

        if ($items->isEmpty()) {
            $this->info('No expired trash items found.');
            return self::SUCCESS;
        }

        $count = $items->count();
        $this->info("Found {$count} items in trash older than {$days} days. Deleting...");

        foreach ($items as $item) {
            $item->permanentDelete();
        }

        $this->info("Successfully deleted {$count} items.");

        return self::SUCCESS;
    }
}
