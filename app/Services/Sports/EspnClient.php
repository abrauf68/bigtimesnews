<?php

namespace App\Services\Sports;

use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Thin, cached client for ESPN's public JSON endpoints.
 *  - every response is cached (short TTL while live, long when finished)
 *  - the last good copy is kept for 3 days and served if ESPN is slow/down ("stale-if-error")
 *  - a lock stops many visitors from hitting ESPN for the same URL at once
 *  - missing scoreboards are fetched in parallel (Http::pool) so the hub page stays fast
 */
class EspnClient
{
    private const SITE = 'https://site.api.espn.com/apis/site/v2/sports';
    private const V2 = 'https://site.api.espn.com/apis/v2/sports';
    private const WEB = 'https://site.web.api.espn.com/apis/site/v2/sports';
    private const STALE_TTL = 259200;

    protected function prefix(): string
    {
        return (string) config('sports.cache_prefix', 'sports:v1:');
    }

    protected function key(string $url, array $q): string
    {
        ksort($q);

        return $this->prefix() . md5($url . '?' . http_build_query($q));
    }

    /** @var array<int,string> failures during this request (shown to admins on the page) */
    protected static array $failures = [];

    public static function failures(): array
    {
        return self::$failures;
    }

    protected function fail(string $url, string $why): void
    {
        self::$failures[] = $why . ' - ' . preg_replace('#^https://#', '', $url);
    }

    protected function http()
    {
        return Http::withHeaders(['Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0 (compatible; BigTimesNews/1.0)'])
            ->withOptions(['verify' => (bool) config('sports.verify_ssl', true)])
            ->connectTimeout(5)->timeout(10);
    }

    public const LAZY_OFF = 0;   // always fetch now (bots, background refreshes)
    public const LAZY_STALE = 1; // use a recent stale copy instantly and refresh after the response; otherwise fetch now
    public const LAZY_FULL = 2;  // never wait for ESPN: stale copy, or an empty shell that the browser fills in right after load

    protected static int $lazy = 0;
    protected static bool $pending = false;
    protected static bool $servedStale = false;

    public static function lazy(int $mode): void
    {
        self::$lazy = $mode;
    }

    /** True when the page was rendered without data (the browser must fetch it). */
    public static function pending(): bool
    {
        return self::$pending;
    }

    /** True when some data on the page came from a stale copy (a quick browser refresh is useful). */
    public static function servedStale(): bool
    {
        return self::$servedStale;
    }

    /** Stale copy that is still recent enough to show (15 min). */
    protected function recentStale(string $key): ?array
    {
        $stale = Cache::get($key . ':stale');
        $at = (int) Cache::get($key . ':at', 0);

        return is_array($stale) && $at > 0 && (time() - $at) < 900 ? $stale : null;
    }

    /** Core cached fetch. Returns decoded JSON or null. */
    public function fetch(string $url, array $query, int $ttl): ?array
    {
        $key = $this->key($url, $query);

        $hit = Cache::get($key);
        if (is_array($hit)) {
            return $hit;
        }

        $stale = Cache::get($key . ':stale');
        $stale = is_array($stale) ? $stale : null;

        if (self::$lazy >= self::LAZY_STALE && !Cache::has($key . ':down')) {
            if ($recent = $this->recentStale($key)) {
                self::$servedStale = true;
                // Refresh after the response has been sent, so the visitor never waits for ESPN.
                app()->terminating(function () use ($url, $query, $ttl, $key) {
                    if (Cache::add($key . ':busy', 1, 15)) {
                        $this->load($url, $query, $ttl, $key);
                    }
                });

                return $recent;
            }
            if (self::$lazy === self::LAZY_FULL) {
                self::$pending = true;
                app()->terminating(function () use ($url, $query, $ttl, $key) {
                    if (Cache::add($key . ':busy', 1, 15)) {
                        $this->load($url, $query, $ttl, $key); // warm it for the browser's follow-up request
                    }
                });

                return null;
            }
        }

        // ESPN recently failed, or another request is already refreshing this URL: serve what we have.
        if (Cache::has($key . ':down') || ($stale && !Cache::add($key . ':busy', 1, 8))) {
            return $stale;
        }

        $json = $this->load($url, $query, $ttl, $key);

        return $json ?? $stale;
    }

    /** Real HTTP call + cache write. */
    protected function load(string $url, array $query, int $ttl, string $key): ?array
    {
        try {
            $response = $this->http()->retry(1, 200, throw: false)->get($url, $query);
            if ($response->successful() && is_array($json = $response->json())) {
                $this->store($key, $json, $ttl);

                return $json;
            }
            Log::warning('ESPN request failed', ['url' => $url, 'query' => $query, 'status' => $response->status()]);
            $this->fail($url, 'HTTP ' . $response->status());
        } catch (\Throwable $e) {
            Log::warning('ESPN request error', ['url' => $url, 'error' => $e->getMessage()]);
            $this->fail($url, \Illuminate\Support\Str::limit($e->getMessage(), 140));
        } finally {
            Cache::forget($key . ':busy');
        }

        Cache::put($key . ':down', 1, 20); // do not hammer a failing endpoint

        return null;
    }

    protected function store(string $key, array $json, int $ttl): void
    {
        Cache::put($key, $json, $ttl);
        Cache::put($key . ':stale', $json, self::STALE_TTL);
        Cache::put($key . ':at', time(), self::STALE_TTL);
    }

    /** @return array{0:string,1:array,2:int} */
    protected function scoreboardRequest(array $lg, ?string $from, ?string $to): array
    {
        $url = self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/scoreboard";
        $q = ['limit' => 300];
        if ($lg['espn_league'] === 'college-football') {
            $q['groups'] = 80; // all FBS games, not just the Top 25
        }
        $ttl = 45;
        if ($from && $lg['sport'] !== 'cricket') {
            $q['dates'] = $to && $to !== $from ? "$from-$to" : $from;
            $today = now(SportsRegistry::tz())->format('Ymd');
            if ($to === null || $to === $from) {
                $ttl = $from < $today ? 3600 : ($from > $today ? 900 : 45);
            } else {
                $ttl = 60;
            }
        }

        return [$url, $q, $ttl];
    }

    public function scoreboard(array $lg, ?string $from = null, ?string $to = null): ?array
    {
        [$url, $q, $ttl] = $this->scoreboardRequest($lg, $from, $to);
        $json = $this->fetch($url, $q, $ttl);

        // A date-range request can be refused; the plain scoreboard (ESPN's own "current games") almost always works.
        if ($json === null && $from) {
            $json = $this->current($lg);
        }

        return $json;
    }

    /** ESPN's default scoreboard: today's games (NBA/NHL/MLB) or the current week (NFL / college football). */
    public function current(array $lg): ?array
    {
        [$url, $q, $ttl] = $this->scoreboardRequest($lg, null, null);

        return $this->fetch($url, $q, $ttl);
    }

    /**
     * Several leagues at once; cache misses are fetched in parallel.
     * @param array<string,array> $leagues slug => league
     * @return array<string,?array> slug => scoreboard json
     */
    public function scoreboards(array $leagues, ?string $from = null, ?string $to = null): array
    {
        $out = [];
        $miss = [];
        $refresh = [];

        foreach ($leagues as $slug => $lg) {
            [$url, $q, $ttl] = $this->scoreboardRequest($lg, $from, $to);
            $key = $this->key($url, $q);
            $hit = Cache::get($key);
            if (is_array($hit)) {
                $out[$slug] = $hit;
            } elseif (Cache::has($key . ':down')) {
                $out[$slug] = Cache::get($key . ':stale');
            } elseif (self::$lazy >= self::LAZY_STALE && ($recent = $this->recentStale($key))) {
                $out[$slug] = $recent;
                self::$servedStale = true;
                $refresh[$slug] = [$url, $q, $ttl, $key];
            } elseif (self::$lazy === self::LAZY_FULL) {
                $out[$slug] = null;
                self::$pending = true;
                $refresh[$slug] = [$url, $q, $ttl, $key];
            } else {
                $miss[$slug] = [$url, $q, $ttl, $key];
            }
        }

        if ($refresh) {
            app()->terminating(fn () => $this->pool($refresh, $leagues));
        }
        if ($miss) {
            $out = $this->pool($miss, $leagues) + $out;
        }

        return $out;
    }

    /** Parallel HTTP for several scoreboards; stores each result. @return array<string,?array> */
    protected function pool(array $miss, array $leagues): array
    {
        $out = [];
        try {
            $responses = Http::pool(function ($pool) use ($miss) {
                $reqs = [];
                foreach ($miss as $slug => [$url, $q]) {
                    $reqs[] = $pool->as($slug)->withHeaders(['Accept' => 'application/json', 'User-Agent' => 'Mozilla/5.0 (compatible; BigTimesNews/1.0)'])
                        ->withOptions(['verify' => (bool) config('sports.verify_ssl', true)])->connectTimeout(5)->timeout(10)->get($url, $q);
                }

                return $reqs;
            });
        } catch (\Throwable $e) {
            Log::warning('ESPN pool error', ['error' => $e->getMessage()]);
            $this->fail('pool', \Illuminate\Support\Str::limit($e->getMessage(), 140));
            $responses = [];
        }

        foreach ($miss as $slug => [$url, $q, $ttl, $key]) {
            $r = $responses[$slug] ?? null;
            if ($r instanceof Response && $r->successful() && is_array($json = $r->json())) {
                $this->store($key, $json, $ttl);
                $out[$slug] = $json;
            } else {
                $this->fail($url, $r instanceof Response ? 'HTTP ' . $r->status() : 'no response');
                Cache::put($key . ':down', 1, 20);
                $stale = Cache::get($key . ':stale');
                $out[$slug] = is_array($stale) ? $stale : $this->current($leagues[$slug]);
            }
        }

        return $out;
    }

    public function standings(array $lg): ?array
    {
        $json = $this->fetch(self::V2 . "/{$lg['espn_sport']}/{$lg['espn_league']}/standings", [], 1800);
        $hasRows = $json && (!empty($json['children']) || !empty($json['standings']['entries']));
        if (!$hasRows && $lg['sport'] === 'cricket') {
            $json = $this->fetch(self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/standings", [], 1800) ?: $json;
        }

        return $json;
    }

    public function summary(array $lg, string $eventId, bool $live = false, bool $final = false): ?array
    {
        $ttl = $live ? 20 : ($final ? 21600 : 300);
        if ($lg['sport'] === 'cricket') {
            // Cricket scorecards live on the "web" host and need lang/region.
            return $this->fetch(self::WEB . "/{$lg['espn_sport']}/{$lg['espn_league']}/summary", ['event' => $eventId, 'lang' => 'en', 'region' => 'in'], $ttl);
        }

        return $this->fetch(self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/summary", ['event' => $eventId], $ttl);
    }

    /**
     * Every cricket series ESPN currently lists (internationals, bilateral tours, IPL, BBL, ...), with its live/upcoming/recent matches.
     * One cheap call, cached for 2 minutes.
     */
    public function cricketSeries(): ?array
    {
        return $this->fetch('https://site.api.espn.com/apis/personalized/v2/scoreboard/header', ['sport' => 'cricket', 'region' => 'in', 'lang' => 'en', 'tz' => SportsRegistry::tz()], 120);
    }

    /** @return array{0:string,1:array} */
    public function cricketHeaderRequest(): array
    {
        return ['https://site.api.espn.com/apis/personalized/v2/scoreboard/header', ['sport' => 'cricket', 'region' => 'in', 'lang' => 'en', 'tz' => SportsRegistry::tz()]];
    }

    public function cricketCacheKey(): string
    {
        return $this->key('https://site.api.espn.com/apis/personalized/v2/scoreboard/header', ['sport' => 'cricket', 'region' => 'in', 'lang' => 'en', 'tz' => SportsRegistry::tz()]);
    }

    /** Uncached request for the diagnostics page: [http status, bytes, ms, json|null, error]. */
    public function probe(string $url, array $query = []): array
    {
        $t = microtime(true);
        try {
            $r = $this->http()->get($url, $query);

            return [$r->status(), strlen($r->body()), (int) ((microtime(true) - $t) * 1000), $r->successful() ? $r->json() : null, null];
        } catch (\Throwable $e) {
            return [0, 0, (int) ((microtime(true) - $t) * 1000), null, $e->getMessage()];
        }
    }

    /** @return array{0:string,1:array} url + query of the summary call (for diagnostics). */
    public function summaryRequest(array $lg, string $eventId): array
    {
        return $lg['sport'] === 'cricket'
            ? [self::WEB . "/{$lg['espn_sport']}/{$lg['espn_league']}/summary", ['event' => $eventId, 'lang' => 'en', 'region' => 'in']]
            : [self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/summary", ['event' => $eventId]];
    }

    public function urls(array $lg): array
    {
        return [
            'scoreboard' => self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/scoreboard",
            'standings' => self::V2 . "/{$lg['espn_sport']}/{$lg['espn_league']}/standings",
            'teams' => self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/teams",
        ];
    }

    public function teams(array $lg): ?array
    {
        return $this->fetch(self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/teams", ['limit' => 500], 43200);
    }

    public function roster(array $lg, string $teamId): ?array
    {
        return $this->fetch(self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/teams/{$teamId}/roster", [], 21600);
    }

    /** Cache-only (never calls ESPN): the league page's default scoreboard, for the sitemap. */
    public function cachedScoreboard(array $lg, string $from, string $to): ?array
    {
        [$url, $q] = $this->scoreboardRequest($lg, $from, $to);
        $v = Cache::get($this->key($url, $q)) ?? Cache::get($this->key($url, $q) . ':stale');

        return is_array($v) ? $v : null;
    }

    /** Cache-only: the team list of a league, for the sitemap. */
    public function cachedTeams(array $lg): ?array
    {
        $key = $this->key(self::SITE . "/{$lg['espn_sport']}/{$lg['espn_league']}/teams", ['limit' => 500]);
        $v = Cache::get($key) ?? Cache::get($key . ':stale');

        return is_array($v) ? $v : null;
    }
}
