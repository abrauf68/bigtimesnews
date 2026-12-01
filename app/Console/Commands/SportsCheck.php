<?php

namespace App\Console\Commands;

use App\Services\Sports\EspnClient;
use App\Services\Sports\SportsData;
use App\Services\Sports\SportsRegistry;
use Illuminate\Console\Command;

class SportsCheck extends Command
{
    protected $signature = 'sports:check {league? : Only this league slug}';
    protected $description = 'Calls ESPN for each configured league and reports what came back (scoreboard, standings, teams).';

    public function handle(EspnClient $espn): int
    {
        $tz = SportsRegistry::tz();
        $from = now($tz)->subDays(3)->format('Ymd');
        $to = now($tz)->addDays(7)->format('Ymd');
        $rows = [];

        foreach (SportsRegistry::leagues($this->argument('league')) as $slug => $lg) {
            $sb = $espn->scoreboard($lg, $from, $to);
            $events = SportsData::events($sb);
            $st = ($lg['standings'] ?? false) ? SportsData::standings($espn->standings($lg)) : [];
            $teams = SportsData::teams($espn->teams($lg));

            $rows[] = [
                $slug,
                $sb === null ? 'FAIL' : 'ok',
                count($events) . ' / raw ' . count($sb['events'] ?? []),
                count($st) . ' groups, ' . array_sum(array_map(fn ($g) => count($g['rows']), $st)) . ' rows',
                count($teams),
            ];
        }

        $this->table(['League', 'Scoreboard', 'Events (parsed / raw)', 'Standings', 'Teams'], $rows);

        if (!$this->argument('league')) {
            $series = SportsData::cricketSeries($espn->cricketSeries());
            $this->line('Cricket series found: ' . count($series));
            foreach (array_slice($series, 0, 25) as $s) {
                $this->line(sprintf('  cricket-%s  %-45s %d event(s)%s', $s['id'], $s['name'], count($s['events']), $s['tournament'] ? '  [tournament]' : ''));
            }
        }
        $this->line('"FAIL" = ESPN not reachable from this server (check outbound HTTPS). "parsed" lower than "raw" means some events could not be read.');

        return self::SUCCESS;
    }
}
