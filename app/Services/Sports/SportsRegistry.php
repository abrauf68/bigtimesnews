<?php

namespace App\Services\Sports;

use Illuminate\Support\Str;

/** Resolves sports / leagues from config/sports.php and builds our public URLs. */
class SportsRegistry
{
    public static function sports(): array
    {
        return config('sports.sports', []);
    }

    public static function sport(string $slug): ?array
    {
        $s = config("sports.sports.$slug");

        return $s ? $s + ['slug' => $slug] : null;
    }

    /** @return array<string,array> slug => league */
    public static function leagues(?string $sport = null): array
    {
        $out = [];
        foreach (config('sports.leagues', []) as $slug => $lg) {
            if ($sport === null || $lg['sport'] === $sport) {
                $out[$slug] = $lg + ['slug' => $slug];
            }
        }

        return $out;
    }

    public static function league(string $slug): ?array
    {
        $lg = config("sports.leagues.$slug");
        if ($lg) {
            return $lg + ['slug' => $slug];
        }

        if (preg_match('/^cricket-(\d+)$/', $slug, $m)) {
            return self::cricketLeague($m[1]);
        }

        return null;
    }

    /** @var array<string,array>|null */
    protected static ?array $series = null;

    /** All cricket series ESPN currently lists, keyed by id (one cached call per request). */
    public static function cricketSeries(): array
    {
        if (self::$series === null) {
            self::$series = [];
            foreach (SportsData::cricketSeries(app(EspnClient::class)->cricketSeries()) as $s) {
                self::$series[$s['id']] = $s;
            }
        }

        return self::$series;
    }

    public static function cricketLeague(string $id): array
    {
        $s = self::cricketSeries()[$id] ?? null;
        $name = $s['name'] ?? 'Cricket Series';

        return [
            'slug' => 'cricket-' . $id,
            'sport' => 'cricket',
            'espn_sport' => 'cricket',
            'espn_league' => $id,
            'name' => $s['short'] ?? $name,
            'full' => $name,
            'standings' => $s['tournament'] ?? true,
            'dynamic' => true,
        ];
    }

    /** Slug + display name for a cricket series, used in URLs: cricket-23694 */
    public static function cricketSlug(string $id): string
    {
        return 'cricket-' . $id;
    }

    public static function terms(array $league): array
    {
        return config("sports.sports.{$league['sport']}.terms", ['scorecard' => 'Box Score', 'commentary' => 'Commentary', 'squad' => 'Roster']);
    }

    public static function tz(): string
    {
        return config('sports.timezone', 'America/New_York');
    }

    public static function slugId(string $name, string $id): string
    {
        return (Str::slug($name) ?: 'match') . '-' . $id;
    }

    public static function idFromSlug(string $slugId): ?string
    {
        return preg_match('/-([A-Za-z0-9]+)$/', $slugId, $m) ? $m[1] : (ctype_digit($slugId) ? $slugId : null);
    }

    public static function matchUrl(string $league, array $event, ?string $tab = null): string
    {
        $base = url('/sports/' . $league . '/match/' . self::slugId($event['name'] ?? 'match', $event['id']));

        return $tab && $tab !== 'overview' ? $base . '/' . $tab : $base;
    }

    public static function teamUrl(string $league, array $team): string
    {
        return url('/sports/' . $league . '/teams/' . self::slugId($team['name'] ?? 'team', (string) $team['id']));
    }

    /** Static URLs for the sitemap (no API calls). */
    public static function sitemapEntries(): array
    {
        $rows = [['loc' => url('/sports'), 'changefreq' => 'always', 'priority' => '0.9'], ['loc' => url('/sports/live'), 'changefreq' => 'always', 'priority' => '0.8']];
        foreach (self::sports() as $slug => $_) {
            $rows[] = ['loc' => url('/sports/' . $slug), 'changefreq' => 'hourly', 'priority' => '0.7'];
        }
        foreach (self::leagues() as $slug => $lg) {
            $rows[] = ['loc' => url('/sports/' . $slug), 'changefreq' => 'hourly', 'priority' => '0.8'];
            foreach (['schedule', 'teams'] + (($lg['standings'] ?? false) ? [2 => 'standings'] : []) as $sub) {
                $rows[] = ['loc' => url("/sports/$slug/$sub"), 'changefreq' => 'daily', 'priority' => '0.6'];
            }
        }

        // Team pages and recent/upcoming game pages: only from the cache (the sitemap must never trigger API calls).
        $espn = app(EspnClient::class);
        $tz = self::tz();
        $from = now($tz)->subDays((int) config('sports.days_back', 3))->format('Ymd');
        $to = now($tz)->addDays((int) config('sports.days_ahead', 7))->format('Ymd');
        foreach (self::leagues() as $slug => $lg) {
            foreach (SportsData::teams($espn->cachedTeams($lg)) as $t) {
                $rows[] = ['loc' => self::teamUrl($slug, $t), 'changefreq' => 'weekly', 'priority' => '0.5'];
            }
            foreach (SportsData::events($espn->cachedScoreboard($lg, $from, $to)) as $e) {
                $done = $e['state'] === 'post';
                $rows[] = ['loc' => self::matchUrl($slug, $e), 'changefreq' => $done ? 'monthly' : 'hourly', 'priority' => $done ? '0.5' : '0.7', 'lastmod' => $done && $e['date'] ? $e['date']->toAtomString() : null];
            }
        }

        // Cricket series: only if already cached (the sitemap must never trigger API calls).
        $cached = \Illuminate\Support\Facades\Cache::get(self::cricketCacheKey());
        if (is_array($cached)) {
            foreach (SportsData::cricketSeries($cached) as $s) {
                $slug = 'cricket-' . $s['id'];
                $rows[] = ['loc' => url('/sports/' . $slug), 'changefreq' => 'hourly', 'priority' => '0.7'];
                if ($s['tournament']) {
                    $rows[] = ['loc' => url("/sports/$slug/standings"), 'changefreq' => 'daily', 'priority' => '0.5'];
                }
            }
        }

        return $rows;
    }

    protected static function cricketCacheKey(): string
    {
        return app(EspnClient::class)->cricketCacheKey();
    }
}
