<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Services\Sports\EspnClient;
use App\Services\Sports\SportsData;
use App\Services\Sports\SportsRegistry;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class SportsController extends Controller
{
    public function __construct(protected EspnClient $espn)
    {
        // Speed: a normal visitor never waits for ESPN. The page is built from cache (or an empty shell) and the browser fills in
        // fresh data right after load. Search-engine bots and the browser's own fill-in request get complete, fresh HTML.
        $r = request();
        $fill = $r->headers->has('X-Sx-Fill');
        $bot = (bool) preg_match('/bot|crawl|spider|slurp|bing|google|yandex|duckduck|baidu|facebookexternalhit|twitterbot|whatsapp|telegram|linkedin|lighthouse|pagespeed/i', (string) $r->userAgent());
        EspnClient::lazy($fill || $bot ? EspnClient::LAZY_OFF : EspnClient::LAZY_FULL);
    }

    /** Renders a view and tells the layout whether the browser still has to fetch data (shell / stale copy). */
    protected function render(string $view, array $data = [])
    {
        view()->share('sxPending', EspnClient::pending());
        view()->share('sxStale', EspnClient::servedStale());

        return response()->view($view, $data);
    }

    protected function cacheHeaders($response, bool $live)
    {
        if (EspnClient::pending() || EspnClient::servedStale()) {
            return $response->header('Cache-Control', 'no-store'); // never let a shell or stale page be cached by a CDN
        }

        return $response->header('Cache-Control', $live ? 'public, max-age=20' : 'public, max-age=120');
    }

    protected function today(): string
    {
        return now(SportsRegistry::tz())->format('Ymd');
    }

    /** Admin-only: what does ESPN return for every league from THIS server, and what did we manage to parse? */
    public function debug(Request $request)
    {
        abort_unless(auth()->check() && auth()->user()->can('view setting'), 403);

        $tz = SportsRegistry::tz();
        $from = now($tz)->subDays(3)->format('Ymd');
        $to = now($tz)->addDays(7)->format('Ymd');
        $rows = [];
        foreach (SportsRegistry::leagues() as $slug => $lg) {
            $u = $this->espn->urls($lg);
            [$st, $bytes, $ms, $json, $err] = $this->espn->probe($u['scoreboard'], ['limit' => 300, 'dates' => "$from-$to"]);
            [$st2, , , $sj] = $this->espn->probe($u['standings']);
            $rows[] = [
                'slug' => $slug, 'url' => $u['scoreboard'], 'status' => $st, 'ms' => $ms, 'bytes' => $bytes, 'err' => $err,
                'raw' => count($json['events'] ?? []), 'parsed' => count(SportsData::events($json)),
                'st_status' => $st2, 'st_groups' => count(SportsData::standings($sj)),
            ];
        }

        [$hu, $hq] = $this->espn->cricketHeaderRequest();
        [$cst, $cbytes, $cms, $cjson, $cerr] = $this->espn->probe($hu, $hq);
        $series = SportsData::cricketSeries($cjson);

        $outline = null;
        if ($request->filled('league') && $request->filled('event') && ($lg = SportsRegistry::league((string) $request->query('league')))) {
            [, , , $sum] = $this->espn->probe(...$this->espn->summaryRequest($lg, (string) $request->query('event')));
            $outline = $sum ? SportsData::outline($sum) : ['(summary request failed)'];
        }

        return $this->render('frontend.sports.debug', compact('rows', 'series', 'cst', 'cbytes', 'cms', 'cerr', 'outline'))->header('Cache-Control', 'no-store')->header('X-Robots-Tag', 'noindex');
    }

    // ---- /sports and /sports/live and /sports/{sport} ------------------------

    public function hub()
    {
        $data = $this->boards(SportsRegistry::leagues(), true);

        return $this->cacheHeaders($this->render('frontend.sports.hub', $data + ['sport' => null]), $data['liveCount'] > 0);
    }

    public function live()
    {
        $data = $this->boards(SportsRegistry::leagues(), true);

        return $this->cacheHeaders($this->render('frontend.sports.live', $data), $data['liveCount'] > 0);
    }

    /** Resolves /sports/{slug}: a sport (basketball) or a league (nba). */
    public function show(Request $request, string $slug)
    {
        if ($lg = SportsRegistry::league($slug)) {
            return $this->league($request, $lg);
        }

        if ($sport = SportsRegistry::sport($slug)) {
            $data = $this->boards(SportsRegistry::leagues($slug), $slug === 'cricket', $slug === 'cricket');

            return $this->cacheHeaders($this->render('frontend.sports.hub', $data + ['sport' => $sport + ['slug' => $slug]]), $data['liveCount'] > 0);
        }

        abort(404);
    }

    /**
     * Today's scoreboards for a set of leagues (fetched in parallel), plus every active cricket series when asked.
     * Hub pages look one day back and one ahead so they are never empty between game days.
     */
    protected function boards(array $leagues, bool $withCricket = false, bool $onlyCricket = false): array
    {
        $tz = SportsRegistry::tz();
        $from = now($tz)->subDay()->format('Ymd');
        $to = now($tz)->addDay()->format('Ymd');
        $json = $onlyCricket ? [] : $this->espn->scoreboards($leagues, $from, $to);

        $sections = [];
        $liveCount = 0;
        foreach ($onlyCricket ? [] : $leagues as $slug => $lg) {
            $events = SportsData::events($json[$slug] ?? null);
            if (!$events && $lg['sport'] !== 'cricket') {
                // Nothing in the +/-1 day window (e.g. NFL on a Tuesday): show ESPN's current games / current week instead.
                $events = SportsData::events($this->espn->current($lg));
            }
            $g = SportsData::group($events);
            $liveCount += count($g['live']);
            $sections[$slug] = ['league' => $lg, 'groups' => $g, 'count' => count($events), 'ok' => ($json[$slug] ?? null) !== null];
        }

        if ($withCricket) {
            $series = array_values(SportsRegistry::cricketSeries());
            usort($series, function ($a, $b) {
                $la = count(array_filter($a['events'], fn ($e) => $e['state'] === 'in'));
                $lb = count(array_filter($b['events'], fn ($e) => $e['state'] === 'in'));

                return [$lb, count($b['events'])] <=> [$la, count($a['events'])];
            });
            foreach (array_slice($series, 0, $onlyCricket ? 14 : 3) as $sr) {
                if (!$sr['events']) {
                    continue;
                }
                $lg = SportsRegistry::cricketLeague($sr['id']);
                $g = SportsData::group($sr['events']);
                $liveCount += count($g['live']);
                $sections[$lg['slug']] = ['league' => $lg, 'groups' => $g, 'count' => count($sr['events']), 'ok' => true];
            }
        }

        return ['sections' => $sections, 'liveCount' => $liveCount];
    }

    // ---- League pages --------------------------------------------------------

    protected function league(Request $request, array $lg)
    {
        $tz = SportsRegistry::tz();
        $isCricket = $lg['sport'] === 'cricket';
        $dateParam = $request->query('date');
        $single = null;

        if (!$isCricket && $dateParam && preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam) && ($d = \Carbon\Carbon::createFromFormat('Y-m-d', $dateParam, $tz))) {
            $single = $d;
            $json = $this->espn->scoreboard($lg, $d->format('Ymd'));
        } elseif ($isCricket) {
            $json = $this->espn->scoreboard($lg);
        } else {
            $from = now($tz)->subDays((int) config('sports.days_back', 3))->format('Ymd');
            $to = now($tz)->addDays((int) config('sports.days_ahead', 7))->format('Ymd');
            $json = $this->espn->scoreboard($lg, $from, $to);
        }

        $events = SportsData::events($json);

        if ($isCricket) {
            // The series header carries live/upcoming matches that the per-series scoreboard can miss; merge by id.
            $byId = [];
            foreach ($events as $e) {
                $byId[$e['id']] = $e;
            }
            foreach ((SportsRegistry::cricketSeries()[$lg['espn_league']]['events'] ?? []) as $e) {
                $byId[$e['id']] ??= $e;
            }
            $events = array_values($byId);
        }

        $groups = SportsData::group($events);

        $resp = $this->render('frontend.sports.league', [
            'league' => $lg,
            'groups' => $groups,
            'single' => $single,
            'ok' => $json !== null || $events !== [],
            'season' => $json['leagues'][0]['season']['displayName'] ?? ($json['season']['year'] ?? null),
        ]);

        return $this->cacheHeaders($resp, count($groups['live']) > 0);
    }

    public function standings(string $league)
    {
        $lg = SportsRegistry::league($league);
        abort_unless($lg && ($lg['standings'] ?? false), 404);

        $json = $this->espn->standings($lg);
        $groups = SportsData::standings($json);

        return $this->cacheHeaders($this->render('frontend.sports.standings', ['league' => $lg, 'groups' => $groups, 'ok' => $json !== null]), false);
    }

    public function schedule(string $league)
    {
        $lg = SportsRegistry::league($league);
        abort_unless($lg, 404);

        $tz = SportsRegistry::tz();
        $json = $this->espn->scoreboard($lg, now($tz)->format('Ymd'), now($tz)->addDays(14)->format('Ymd'));
        $events = SportsData::events($json);
        if ($lg['sport'] === 'cricket') {
            $byId = array_column($events, null, 'id');
            foreach ((SportsRegistry::cricketSeries()[$lg['espn_league']]['events'] ?? []) as $e) {
                $byId[$e['id']] ??= $e;
            }
            $events = array_values($byId);
            $json = $json ?? [];
        }
        $groups = SportsData::group($events);

        return $this->cacheHeaders($this->render('frontend.sports.schedule', ['league' => $lg, 'groups' => $groups, 'ok' => $json !== null]), false);
    }

    public function teams(string $league)
    {
        $lg = SportsRegistry::league($league);
        abort_unless($lg, 404);

        $json = $this->espn->teams($lg);

        return $this->cacheHeaders($this->render('frontend.sports.teams', ['league' => $lg, 'teams' => SportsData::teams($json), 'ok' => $json !== null]), false);
    }

    public function team(string $league, string $teamSlug)
    {
        $lg = SportsRegistry::league($league);
        abort_unless($lg, 404);
        $id = SportsRegistry::idFromSlug($teamSlug);
        abort_unless($id, 404);

        EspnClient::lazy(request()->headers->has('X-Sx-Fill') ? EspnClient::LAZY_OFF : EspnClient::LAZY_STALE);
        $json = $this->espn->roster($lg, $id);
        abort_unless($json, 404);

        $team = $json['team'] ?? [];
        $name = $team['displayName'] ?? ucwords(str_replace('-', ' ', preg_replace('/-\d+$/', '', $teamSlug)));

        return $this->cacheHeaders($this->render('frontend.sports.team', [
            'league' => $lg,
            'team' => ['id' => $id, 'name' => $name, 'logo' => $team['logo'] ?? ($team['logos'][0]['href'] ?? ''), 'record' => $team['recordSummary'] ?? '', 'standing' => $team['standingSummary'] ?? ''],
            'groups' => SportsData::roster($json),
        ]), false);
    }

    // ---- Match page (overview / scorecard / commentary / squad) --------------

    public function match(string $league, string $slugId, ?string $tab = null)
    {
        $lg = SportsRegistry::league($league);
        abort_unless($lg, 404);

        $tab = $tab ?: 'overview';
        abort_unless(in_array($tab, ['overview', 'scorecard', 'commentary', 'squad'], true), 404);

        $id = SportsRegistry::idFromSlug($slugId);
        abort_unless($id, 404);

        EspnClient::lazy(request()->headers->has('X-Sx-Fill') ? EspnClient::LAZY_OFF : EspnClient::LAZY_STALE); // one request: block only when nothing is cached

        // A first peek (cached) tells us whether the match is live or finished, so the right TTL is used.
        $stateKey = "sports:state:$league:$id";
        $state = Cache::get($stateKey);
        $json = $this->espn->summary($lg, $id, $state === 'in', $state === 'post');
        abort_unless($json, 404);

        $m = SportsData::summary($json, $lg);
        abort_unless(!empty($m['event']), 404);

        $event = $m['event'];
        Cache::put($stateKey, $event['state'], 3600);

        // Canonical slug: redirect if the name part is wrong/missing (keeps one URL per match).
        $canonical = SportsRegistry::slugId($event['name'], $id);
        if ($slugId !== $canonical) {
            return redirect()->to(SportsRegistry::matchUrl($league, $event, $tab), 301);
        }

        $tabs = ['overview' => true];
        $tabs['scorecard'] = !empty($m['box']) || !empty($m['cricket']) || !empty($m['teamStats']['rows']);
        $tabs['commentary'] = !empty($m['commentary']);
        $tabs['squad'] = !empty($m['squads']);
        if (!($tabs[$tab] ?? false)) {
            // This game has no data for that tab (yet): send the reader to the overview instead of a 404.
            return redirect()->to(SportsRegistry::matchUrl($league, $event), 302);
        }

        $resp = $this->render('frontend.sports.match', [
            'league' => $lg,
            'm' => $m,
            'event' => $event,
            'tab' => $tab,
            'tabs' => array_keys(array_filter($tabs)),
            'terms' => SportsRegistry::terms($lg),
            'slugId' => $canonical,
        ]);

        return $this->cacheHeaders($resp, $event['state'] === 'in');
    }
}
