<?php

namespace App\Console\Commands;

use App\Enums\IssuanceCategory;
use App\Models\Issuance;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Copies the legacy `rood_orders` into `issuances`. Reads the `legacy`
 * connection (LEGACY_DB_*) and never writes to it. Idempotent: rows keep their
 * legacy ids and are updated if run again. The files are not copied: paths stay
 * as they were (`uploads/...`) and are read from ROOMS_LEGACY_ROOT until the
 * folder is copied under storage/app/private. Who added a row is not carried
 * over (legacy user ids are not this app's).
 */
class ImportLegacyRooms extends Command
{
    protected $signature = 'rooms:import-legacy';

    protected $description = 'Import the legacy ROOMS issuances (read-only on the legacy database)';

    public function handle(): int
    {
        if (! config('database.connections.legacy.database')) {
            $this->error('Set LEGACY_DB_DATABASE to the legacy IMIS database first.');

            return self::FAILURE;
        }

        $legacy = DB::connection('legacy');

        if (! $legacy->getSchemaBuilder()->hasTable('rood_orders')) {
            $this->error('rood_orders is not in the legacy database.');

            return self::FAILURE;
        }

        $imported = 0;
        $skipped = [];

        foreach ($legacy->table('rood_orders')->orderBy('id')->get() as $row) {
            $row = (array) $row;
            $category = IssuanceCategory::tryFrom((int) $row['reference_type']);
            $title = trim((string) preg_replace('/\s*[\r\n]+\s*/', ' ', (string) $row['file_name']));

            if ($category === null || $title === '' || empty($row['issuance_date']) || empty($row['upload_file'])) {
                $skipped[] = "#{$row['id']}: missing category, title, date or file";

                continue;
            }

            $issuance = Issuance::withTrashed()->find($row['id']) ?? new Issuance;
            $issuance->id = $row['id'];
            $issuance->forceFill([
                'category' => $category,
                'title' => $title,
                'issued_on' => $row['issuance_date'],
                'file_path' => $row['upload_file'],
                'deleted_at' => $row['deleted_at'] ?? null,
            ])->save();

            $imported++;
        }

        $this->info("rood_orders: {$imported} imported, ".count($skipped).' skipped.');

        foreach ($skipped as $line) {
            $this->warn($line);
        }

        return self::SUCCESS;
    }
}
