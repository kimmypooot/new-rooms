<?php

namespace App\Console\Commands;

use App\Models\Issuance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

/**
 * Removes issuances deleted more than 30 days ago, and their files (the legacy
 * `rood_purge_deleted.php`). A file still read from the legacy folder is left
 * there: the legacy folder is never written to.
 */
class PurgeDeletedIssuances extends Command
{
    public const RETENTION_DAYS = 30;

    protected $signature = 'rooms:purge-deleted';

    protected $description = 'Permanently remove issuances deleted more than 30 days ago';

    public function handle(): int
    {
        $purged = 0;

        Issuance::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(self::RETENTION_DAYS))
            ->each(function (Issuance $issuance) use (&$purged) {
                if (Storage::exists($issuance->file_path)) {
                    Storage::delete($issuance->file_path);
                }

                $issuance->forceDelete();
                $purged++;
            });

        $this->info("Purged {$purged} issuance(s) deleted more than ".self::RETENTION_DAYS.' days ago.');

        return self::SUCCESS;
    }
}
