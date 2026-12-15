<?php

namespace App\Console\Commands;

use App\Models\IndexingUrl;
use Illuminate\Console\Command;

class GoogleIndexingPurgeExcluded extends Command
{
    protected $signature = 'google-indexing:purge-excluded {--dry-run : only count, delete nothing}';
    protected $description = 'Removes live-sports match, team and cricket-series URLs (noindex pages) from the Google Indexing list.';

    public function handle(): int
    {
        $query = IndexingUrl::query()->where(function ($q) {
            $q->where('url', 'like', '%/sports/%/match/%')
                ->orWhere('url', 'like', '%/sports/%/teams/%')
                ->orWhere('url', 'like', '%/sports/%/teams')
                ->orWhere('url', 'like', '%/sports/cricket-%');
        });

        $count = (clone $query)->count();
        if ($this->option('dry-run')) {
            $this->info("{$count} URL(s) would be removed.");

            return self::SUCCESS;
        }

        $removed = 0;
        (clone $query)->select('id')->chunkById(500, function ($rows) use (&$removed) {
            $removed += IndexingUrl::whereIn('id', $rows->pluck('id'))->delete();
        });

        $this->info("Removed {$removed} URL(s). They cannot be re-added (sitemap, CSV and manual import now skip them).");

        return self::SUCCESS;
    }
}
