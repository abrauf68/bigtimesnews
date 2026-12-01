<?php

namespace App\Console\Commands;

use App\Services\Sports\EspnClient;
use App\Services\Sports\SportsData;
use App\Services\Sports\SportsRegistry;
use Illuminate\Console\Command;

class SportsDump extends Command
{
    protected $signature = 'sports:dump {league} {event? : Event id (from a match URL). Without it the latest scoreboard event is used}';
    protected $description = 'Prints the JSON key outline of an ESPN scoreboard/summary and what our parser extracted (for debugging a league).';

    public function handle(EspnClient $espn): int
    {
        $lg = SportsRegistry::league($this->argument('league'));
        if (!$lg) {
            $this->error('Unknown league slug.');

            return self::FAILURE;
        }

        $id = $this->argument('event');
        if (!$id) {
            $tz = SportsRegistry::tz();
            $events = SportsData::events($espn->scoreboard($lg, now($tz)->subDays(3)->format('Ymd'), now($tz)->addDays(3)->format('Ymd')));
            $id = $events[0]['id'] ?? null;
            if (!$id) {
                $this->error('No events found on the scoreboard.');

                return self::FAILURE;
            }
            $this->info("Using event $id ({$events[0]['name']})");
        }

        $json = $espn->summary($lg, (string) $id);
        if (!$json) {
            $this->error('Summary request failed.');

            return self::FAILURE;
        }

        $this->line('--- JSON outline (summary) ---');
        $this->outline($json, '', 0);

        $m = SportsData::summary($json, $lg);
        $this->line('--- Parsed ---');
        foreach (['leaders', 'teamStats', 'scoring', 'box', 'cricket', 'commentary', 'squads'] as $k) {
            $v = $m[$k] ?? [];
            $this->line(sprintf('%-11s %s', $k, is_array($v) ? count($v) . ' item(s)' : (string) $v));
        }

        return self::SUCCESS;
    }

    protected function outline($node, string $path, int $depth): void
    {
        if (!is_array($node) || $depth > 3) {
            return;
        }
        $isList = array_is_list($node);
        if ($isList) {
            $this->line(sprintf('%s[] x%d', $path ?: '$', count($node)));
            if ($node) {
                $this->outline($node[0], $path . '[0]', $depth + 1);
            }

            return;
        }
        foreach ($node as $k => $v) {
            $p = ($path ? $path . '.' : '') . $k;
            $this->line($p . (is_array($v) ? (array_is_list($v) ? ' [] x' . count($v) : ' {}') : ' = ' . mb_strimwidth((string) (is_bool($v) ? ($v ? 'true' : 'false') : $v), 0, 40, '…')));
            $this->outline($v, $p, $depth + 1);
        }
    }
}
