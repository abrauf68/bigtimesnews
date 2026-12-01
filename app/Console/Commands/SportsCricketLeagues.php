<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class SportsCricketLeagues extends Command
{
    protected $signature = 'sports:cricket-leagues';
    protected $description = 'Lists ESPN cricket league ids so you can add them to config/sports.php.';

    public function handle(): int
    {
        $list = Http::acceptJson()->timeout(15)->get('https://sports.core.api.espn.com/v2/sports/cricket/leagues', ['limit' => 200]);
        if (!$list->successful()) {
            $this->error('Could not reach ESPN (HTTP ' . $list->status() . ').');

            return self::FAILURE;
        }

        $rows = [];
        foreach (($list->json('items') ?? []) as $item) {
            $ref = $item['$ref'] ?? null;
            if (!$ref) {
                continue;
            }
            $r = Http::acceptJson()->timeout(10)->get(str_replace('http://', 'https://', $ref));
            if ($r->successful()) {
                $rows[] = [$r->json('id'), $r->json('name'), $r->json('abbreviation')];
            }
        }
        usort($rows, fn ($a, $b) => strcmp((string) $a[1], (string) $b[1]));
        $this->table(['espn_league id', 'Name', 'Abbr'], $rows);
        $this->line("Add to config/sports.php, e.g.: 'big-bash' => ['sport' => 'cricket', 'espn_sport' => 'cricket', 'espn_league' => '<id>', 'name' => 'Big Bash', 'full' => 'Big Bash League', 'standings' => true],");

        return self::SUCCESS;
    }
}
