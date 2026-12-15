<?php

namespace App\Console\Commands;

use App\Models\IndexingUrl;
use App\Services\GoogleIndexing\UrlRegistrar;
use Illuminate\Console\Command;

class GoogleIndexingPurgeExcluded extends Command
{
    protected $signature = 'google-indexing:purge-excluded {--dry-run : only count, delete nothing}';
    protected $description = 'Removes every live-sports URL (path starting with /sports) from the Google Indexing list.';

    public function handle(): int
    {
        $ids = [];
        $sample = [];
        IndexingUrl::query()->select(['id', 'url'])->chunkById(500, function ($rows) use (&$ids, &$sample) {
            foreach ($rows as $row) {
                if (UrlRegistrar::isExcluded($row->url)) {
                    $ids[] = $row->id;
                    if (count($sample) < 8) {
                        $sample[] = $row->url;
                    }
                }
            }
        });

        if ($this->option('dry-run')) {
            $this->info(count($ids) . ' URL(s) would be removed. Examples:');
            foreach ($sample as $u) {
                $this->line('  ' . $u);
            }

            return self::SUCCESS;
        }

        $removed = 0;
        foreach (array_chunk($ids, 500) as $chunk) {
            $removed += IndexingUrl::whereIn('id', $chunk)->delete();
        }

        $this->info("Removed {$removed} URL(s). Sitemap sync, CSV and manual import will skip /sports URLs from now on.");

        return self::SUCCESS;
    }
}
