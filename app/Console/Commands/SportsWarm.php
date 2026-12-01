<?php

namespace App\Console\Commands;

use App\Services\Sports\EspnClient;
use App\Services\Sports\SportsRegistry;
use Illuminate\Console\Command;

class SportsWarm extends Command
{
    protected $signature = 'sports:warm';
    protected $description = 'Pre-fetches today\'s scoreboards so visitors never wait on ESPN (runs from the scheduler).';

    public function handle(EspnClient $espn): int
    {
        $tz = SportsRegistry::tz();
        $fmt = fn (int $d) => now($tz)->addDays($d)->format('Ymd');
        $leagues = SportsRegistry::leagues();

        // Exactly the windows the pages request, so visitors always hit a warm cache:
        $espn->scoreboards($leagues, $fmt(-1), $fmt(1)); // /sports hub + /sports/live
        $espn->scoreboards($leagues, $fmt(-(int) config('sports.days_back', 3)), $fmt((int) config('sports.days_ahead', 7))); // league pages
        foreach ($leagues as $lg) {
            $espn->scoreboard($lg, $fmt(0), $fmt(14)); // schedule tabs
            $espn->current($lg);                       // "current games" fallback
            if ($lg['standings'] ?? false) {
                $espn->standings($lg);
            }
        }
        $espn->cricketSeries();

        $this->info('Warmed ' . count($leagues) . ' league(s) + cricket.');

        return self::SUCCESS;
    }
}
