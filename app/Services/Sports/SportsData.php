<?php

namespace App\Services\Sports;

use Carbon\Carbon;

/**
 * Turns ESPN JSON into small, predictable arrays for the Blade views.
 * Every accessor is null-safe: if ESPN changes a field, that block simply disappears instead of erroring.
 */
class SportsData
{
    // ---- Events / scoreboard -------------------------------------------------

    public static function events(?array $scoreboard): array
    {
        $out = [];
        foreach (($scoreboard['events'] ?? []) as $e) {
            if ($ev = self::event($e)) {
                $out[$ev['id']] = $ev;
            }
        }

        return array_values($out);
    }

    public static function event(array $e): ?array
    {
        $c = $e['competitions'][0] ?? [];
        $id = (string) ($e['id'] ?? $c['id'] ?? '');
        if ($id === '' || empty($c['competitors'])) {
            return null;
        }

        $competitors = array_values($c['competitors']);
        $home = $away = null;
        foreach ($competitors as $t) {
            if (($t['homeAway'] ?? '') === 'home') {
                $home = self::competitor($t);
            } elseif (($t['homeAway'] ?? '') === 'away') {
                $away = self::competitor($t);
            }
        }
        // Cricket (and some others) have no home/away: keep the listed order (first team reads first).
        if (!$home || !$away) {
            $away = self::competitor($competitors[0]);
            $home = self::competitor($competitors[1] ?? $competitors[0]);
        }

        $statusRoot = $c['status'] ?? $e['status'] ?? [];
        $type = $statusRoot['type'] ?? [];
        $state = $type['state'] ?? 'pre';
        $date = self::date($e['date'] ?? $c['date'] ?? $c['startDate'] ?? null);

        $venue = $c['venue'] ?? [];
        $city = trim(($venue['address']['city'] ?? '') . (isset($venue['address']['state']) ? ', ' . $venue['address']['state'] : ''), ', ');

        $broadcast = [];
        foreach (($c['broadcasts'] ?? []) as $b) {
            foreach (($b['names'] ?? []) as $n) {
                $broadcast[] = $n;
            }
        }
        if (!$broadcast) {
            foreach (($c['geoBroadcasts'] ?? []) as $b) {
                if (!empty($b['media']['shortName'])) {
                    $broadcast[] = $b['media']['shortName'];
                }
            }
        }

        // One consistent name (and so one consistent URL slug) everywhere: scoreboard and summary format it differently.
        $name = ($away['name'] ?? 'TBD') . ' vs ' . ($home['name'] ?? 'TBD');

        return [
            'id' => $id,
            'name' => $name,
            'short' => $e['shortName'] ?? (($away['short'] ?? '') . ' vs ' . ($home['short'] ?? '')),
            'date' => $date,
            'state' => in_array($state, ['pre', 'in', 'post'], true) ? $state : 'pre',
            'completed' => (bool) ($type['completed'] ?? false),
            'detail' => $type['shortDetail'] ?? $type['detail'] ?? '',
            'long_detail' => $type['detail'] ?? $type['shortDetail'] ?? '',
            'summary' => $statusRoot['summary'] ?? ($c['notes'][0]['text'] ?? ($c['notes'][0]['headline'] ?? ($type['description'] ?? ''))),
            'clock' => $statusRoot['displayClock'] ?? '',
            'period' => $statusRoot['period'] ?? null,
            'home' => $home,
            'away' => $away,
            'venue' => $venue['fullName'] ?? '',
            'city' => $city,
            'broadcast' => array_values(array_unique($broadcast)),
            'headline' => $c['notes'][0]['headline'] ?? ($e['season']['slug'] ?? ''),
            'neutral' => (bool) ($c['neutralSite'] ?? false),
        ];
    }

    protected static function competitor(array $t): array
    {
        $team = $t['team'] ?? [];
        $line = [];
        foreach (($t['linescores'] ?? []) as $l) {
            $line[] = $l['displayValue'] ?? (isset($l['value']) ? (string) (int) $l['value'] : '');
        }
        $score = $t['score'] ?? null;
        if (is_array($score)) {
            $score = $score['displayValue'] ?? ($score['value'] ?? null);
        }

        return [
            'id' => (string) ($team['id'] ?? $t['id'] ?? ''),
            'name' => $team['displayName'] ?? $team['name'] ?? $t['athlete']['displayName'] ?? 'TBD',
            'short' => $team['abbreviation'] ?? $team['shortDisplayName'] ?? '',
            'logo' => $team['logo'] ?? ($team['logos'][0]['href'] ?? ''),
            'score' => $score === null ? '' : (string) $score,
            'winner' => (bool) ($t['winner'] ?? false),
            'record' => $t['records'][0]['summary'] ?? '',
            'line' => $line,
            'rank' => $t['curatedRank']['current'] ?? null,
        ];
    }

    public static function date(?string $iso): ?Carbon
    {
        if (!$iso) {
            return null;
        }
        try {
            return Carbon::parse($iso)->setTimezone(SportsRegistry::tz());
        } catch (\Throwable) {
            return null;
        }
    }

    /** Splits into live / upcoming / finished, each sorted for display. */
    public static function group(array $events): array
    {
        $live = $upcoming = $final = [];
        foreach ($events as $e) {
            match ($e['state']) {
                'in' => $live[] = $e,
                'post' => $final[] = $e,
                default => $upcoming[] = $e,
            };
        }
        usort($upcoming, fn ($a, $b) => ($a['date']?->timestamp ?? 0) <=> ($b['date']?->timestamp ?? 0));
        usort($final, fn ($a, $b) => ($b['date']?->timestamp ?? 0) <=> ($a['date']?->timestamp ?? 0));

        return ['live' => $live, 'upcoming' => $upcoming, 'final' => $final];
    }

    // ---- Cricket series (ESPN "personalized header") --------------------------

    /** @return array<int,array{id:string,name:string,short:string,tournament:bool,events:array}> */
    public static function cricketSeries(?array $json): array
    {
        $out = [];
        foreach (($json['sports'] ?? []) as $sp) {
            foreach (($sp['leagues'] ?? []) as $lg) {
                $id = (string) ($lg['id'] ?? '');
                if ($id === '') {
                    continue;
                }
                $events = [];
                foreach (($lg['events'] ?? []) as $e) {
                    if ($ev = self::headerEvent($e)) {
                        $events[$ev['id']] = $ev;
                    }
                }
                $name = $lg['name'] ?? $lg['shortName'] ?? 'Cricket Series';
                $out[$id] = [
                    'id' => $id,
                    'name' => $name,
                    'short' => $lg['shortName'] ?? $lg['abbreviation'] ?? $name,
                    'tournament' => (bool) ($lg['isTournament'] ?? false),
                    'events' => array_values($events),
                ];
            }
        }

        return array_values($out);
    }

    /** Header events are flatter than scoreboard events; both shapes are handled. */
    public static function headerEvent(array $e): ?array
    {
        if (!empty($e['competitions'])) {
            return self::event($e);
        }
        $comps = $e['competitors'] ?? [];
        if (!$comps || empty($e['id'])) {
            return null;
        }

        $full = $e['fullStatus'] ?? [];
        $type = $full['type'] ?? [];
        $state = is_string($e['status'] ?? null) ? $e['status'] : ($type['state'] ?? 'pre');
        $summary = is_string($e['summary'] ?? null) ? $e['summary'] : '';

        $c = [
            'competitors' => array_map(fn ($t) => [
                'homeAway' => $t['homeAway'] ?? null,
                'team' => ['id' => $t['id'] ?? null, 'displayName' => $t['displayName'] ?? $t['name'] ?? 'TBD', 'abbreviation' => $t['abbreviation'] ?? '', 'logo' => $t['logo'] ?? ''],
                'score' => $t['score'] ?? null,
                'winner' => $t['winner'] ?? false,
                'records' => !empty($t['record']) && is_string($t['record']) ? [['summary' => $t['record']]] : [],
            ], $comps),
            'status' => ['type' => ['state' => $state, 'completed' => $state === 'post', 'shortDetail' => $type['shortDetail'] ?? $summary, 'detail' => $type['detail'] ?? $summary], 'summary' => $summary],
            'venue' => ['fullName' => is_string($e['location'] ?? null) ? $e['location'] : ''],
        ];

        return self::event(['id' => $e['id'], 'date' => $e['date'] ?? null, 'competitions' => [$c], 'status' => $c['status']]);
    }

    // ---- Standings -----------------------------------------------------------

    /** @return array<int,array{name:string,columns:array,rows:array}> */
    public static function standings(?array $json): array
    {
        $groups = [];
        self::collectStandings($json ?? [], $groups, '');

        return array_values(array_filter($groups, fn ($g) => $g['rows']));
    }

    protected static function collectStandings(array $node, array &$groups, string $trail): void
    {
        $entries = $node['standings']['entries'] ?? null;
        $name = trim($node['name'] ?? $node['abbreviation'] ?? '');

        if (is_array($entries) && $entries) {
            $columns = [];
            foreach (($entries[0]['stats'] ?? []) as $s) {
                $label = $s['abbreviation'] ?? $s['shortDisplayName'] ?? $s['displayName'] ?? null;
                if ($label && ($s['displayValue'] ?? '') !== '' && !in_array($s['name'] ?? '', ['clincher', 'playoffSeed'], true)) {
                    $columns[$s['name'] ?? $label] = $label;
                }
            }
            $columns = array_slice($columns, 0, 10, true);

            $rows = [];
            foreach ($entries as $en) {
                $stats = [];
                foreach (($en['stats'] ?? []) as $s) {
                    $stats[$s['name'] ?? ''] = $s['displayValue'] ?? (string) ($s['value'] ?? '');
                }
                $team = $en['team'] ?? [];
                $rows[] = [
                    'id' => (string) ($team['id'] ?? ''),
                    'name' => $team['displayName'] ?? $team['name'] ?? '',
                    'logo' => $team['logos'][0]['href'] ?? ($team['logo'] ?? ''),
                    'stats' => $stats,
                    'seed' => (int) ($stats['playoffSeed'] ?? 0),
                ];
            }
            if (array_filter(array_column($rows, 'seed'))) {
                usort($rows, fn ($a, $b) => ($a['seed'] ?: 999) <=> ($b['seed'] ?: 999));
            }

            $groups[] = ['name' => trim($trail . ' ' . $name) ?: 'Standings', 'columns' => $columns, 'rows' => $rows];
        }

        foreach (($node['children'] ?? []) as $child) {
            // Top level wrappers like "National Football League" add no value to the group title.
            self::collectStandings($child, $groups, $entries ? $trail : '');
        }
    }

    // ---- Match summary -------------------------------------------------------

    public static function summary(?array $j, array $league): array
    {
        if (!$j) {
            return [];
        }

        $header = $j['header'] ?? [];
        $comp = $header['competitions'][0] ?? null;
        $event = null;
        if ($comp) {
            $event = self::event([
                'id' => $header['id'] ?? $comp['id'] ?? '',
                'date' => $comp['date'] ?? null,
                'name' => null,
                'competitions' => [$comp],
                'status' => $comp['status'] ?? [],
            ]);
            if ($event && !empty($header['gameNote'])) {
                $event['headline'] = $header['gameNote'];
            }
        }

        $isCricket = $league['sport'] === 'cricket';
        $cricketCard = $isCricket ? self::cricketCard($j) : [];
        $box = self::boxscore($j);

        $info = [];
        $gi = $j['gameInfo'] ?? [];
        if (!empty($gi['venue']['fullName'])) {
            $info['Venue'] = $gi['venue']['fullName'] . (!empty($gi['venue']['address']['city']) ? ', ' . $gi['venue']['address']['city'] : '');
        }
        if (!empty($gi['attendance'])) {
            $info['Attendance'] = number_format((int) $gi['attendance']);
        }
        if (!empty($gi['weather']['displayValue'])) {
            $info['Weather'] = $gi['weather']['displayValue'] . (isset($gi['weather']['temperature']) ? ', ' . $gi['weather']['temperature'] . '°' : '');
        }
        $officials = array_filter(array_map(fn ($o) => $o['displayName'] ?? null, $gi['officials'] ?? []));
        if ($officials) {
            $info['Officials'] = implode(', ', array_slice($officials, 0, 4));
        }

        return [
            'event' => $event,
            'info' => $info,
            'leaders' => self::leaders($j),
            'teamStats' => self::teamStats($j),
            'scoring' => self::scoring($j),
            'box' => $box,
            'cricket' => $cricketCard,
            'notes' => array_values(array_filter(array_map(fn ($n) => is_array($n) ? ($n['text'] ?? $n['headline'] ?? '') : (string) $n, $j['notes'] ?? []))),
            'commentary' => self::commentary($j),
            'squads' => self::squads($j),
            'article' => ['headline' => $j['article']['headline'] ?? '', 'description' => $j['article']['description'] ?? ''],
        ];
    }

    protected static function leaders(array $j): array
    {
        $out = [];
        foreach (($j['leaders'] ?? []) as $teamBlock) {
            $team = $teamBlock['team']['displayName'] ?? '';
            foreach (($teamBlock['leaders'] ?? []) as $cat) {
                $top = $cat['leaders'][0] ?? null;
                if (!$top) {
                    continue;
                }
                $out[] = [
                    'team' => $team,
                    'category' => $cat['displayName'] ?? $cat['name'] ?? '',
                    'player' => $top['athlete']['displayName'] ?? ($top['athlete']['shortName'] ?? ''),
                    'value' => $top['displayValue'] ?? '',
                ];
            }
        }

        return array_slice($out, 0, 14);
    }

    protected static function teamStats(array $j): array
    {
        $teams = $j['boxscore']['teams'] ?? [];
        if (count($teams) < 2) {
            return [];
        }
        $rows = [];
        $second = [];
        foreach (($teams[1]['statistics'] ?? []) as $s) {
            $second[$s['name'] ?? $s['label'] ?? ''] = $s['displayValue'] ?? '';
        }
        foreach (($teams[0]['statistics'] ?? []) as $s) {
            $key = $s['name'] ?? $s['label'] ?? '';
            if (($s['displayValue'] ?? '') === '' || !isset($second[$key])) {
                continue;
            }
            $rows[] = ['label' => $s['label'] ?? $s['name'] ?? '', 'a' => $s['displayValue'], 'b' => $second[$key]];
        }

        return [
            'a' => $teams[0]['team']['displayName'] ?? '',
            'b' => $teams[1]['team']['displayName'] ?? '',
            'rows' => array_slice($rows, 0, 18),
        ];
    }

    protected static function scoring(array $j): array
    {
        $out = [];
        foreach (($j['scoringPlays'] ?? []) as $p) {
            $out[] = [
                'time' => trim(($p['period']['displayValue'] ?? (isset($p['period']['number']) ? 'P' . $p['period']['number'] : '')) . ' ' . ($p['clock']['displayValue'] ?? '')),
                'team' => $p['team']['displayName'] ?? '',
                'text' => $p['text'] ?? '',
                'score' => (isset($p['awayScore'], $p['homeScore'])) ? $p['awayScore'] . ' - ' . $p['homeScore'] : '',
            ];
        }
        if (!$out) {
            foreach (($j['keyEvents'] ?? []) as $p) {
                if (!empty($p['scoringPlay']) || stripos($p['type']['text'] ?? '', 'goal') !== false) {
                    $out[] = ['time' => $p['clock']['displayValue'] ?? '', 'team' => $p['team']['displayName'] ?? '', 'text' => $p['text'] ?? ($p['shortText'] ?? ''), 'score' => ''];
                }
            }
        }

        return array_slice($out, 0, 60);
    }

    /** Player box score tables (NFL/NBA/MLB/NHL and, when present, others). */
    protected static function boxscore(array $j): array
    {
        $out = [];
        foreach (($j['boxscore']['players'] ?? []) as $teamBlock) {
            $tables = [];
            foreach (($teamBlock['statistics'] ?? []) as $s) {
                $labels = $s['labels'] ?? $s['keys'] ?? [];
                $rows = [];
                foreach (($s['athletes'] ?? []) as $a) {
                    $stats = $a['stats'] ?? [];
                    if (!$stats) {
                        continue;
                    }
                    $ath = $a['athlete'] ?? [];
                    $rows[] = [
                        'name' => $ath['displayName'] ?? $ath['shortName'] ?? '',
                        'pos' => $ath['position']['abbreviation'] ?? '',
                        'stats' => array_map(fn ($v) => (string) $v, $stats),
                    ];
                }
                if ($rows && $labels) {
                    $tables[] = [
                        'title' => $s['text'] ?? $s['type'] ?? $s['name'] ?? 'Stats',
                        'labels' => $labels,
                        'rows' => $rows,
                        'totals' => array_map(fn ($v) => (string) $v, $s['totals'] ?? []),
                    ];
                }
            }
            if ($tables) {
                $out[] = ['team' => $teamBlock['team']['displayName'] ?? '', 'logo' => $teamBlock['team']['logo'] ?? '', 'tables' => $tables];
            }
        }

        return $out;
    }

    /** Play-by-play (US sports) or text commentary (soccer / cricket), newest first. */
    protected static function commentary(array $j): array
    {
        $items = [];

        foreach (($j['commentary'] ?? []) as $c) {
            $text = $c['text'] ?? $c['play']['text'] ?? '';
            if ($text === '') {
                continue;
            }
            $items[] = [
                'time' => $c['time']['displayValue'] ?? ($c['over']['overs'] ?? ($c['clock']['displayValue'] ?? '')),
                'text' => $text,
                'type' => $c['play']['type']['text'] ?? ($c['type']['text'] ?? ''),
                'score' => false,
            ];
        }

        if (!$items) {
            $plays = $j['plays'] ?? [];
            if (!$plays && !empty($j['drives'])) {
                foreach (array_merge($j['drives']['previous'] ?? [], isset($j['drives']['current']) ? [$j['drives']['current']] : []) as $d) {
                    foreach (($d['plays'] ?? []) as $p) {
                        $plays[] = $p;
                    }
                }
            }
            foreach ($plays as $p) {
                $text = $p['text'] ?? $p['shortText'] ?? '';
                if ($text === '') {
                    continue;
                }
                $period = $p['period']['displayValue'] ?? (isset($p['period']['number']) ? 'P' . $p['period']['number'] : '');
                $items[] = [
                    'time' => trim($period . ' ' . ($p['clock']['displayValue'] ?? '')),
                    'text' => $text,
                    'type' => $p['type']['text'] ?? '',
                    'score' => !empty($p['scoringPlay']),
                    'tally' => (isset($p['awayScore'], $p['homeScore'])) ? $p['awayScore'] . '-' . $p['homeScore'] : '',
                ];
            }
        }

        // ESPN lists oldest first for plays and soccer commentary; readers want the latest on top.
        return array_slice(array_reverse($items), 0, 250);
    }

    /** Lineups / squads from rosters (soccer, cricket) or from box score players (US sports). */
    protected static function squads(array $j): array
    {
        $out = [];
        foreach (($j['rosters'] ?? []) as $r) {
            $players = [];
            foreach (($r['roster'] ?? []) as $p) {
                $a = $p['athlete'] ?? [];
                $players[] = [
                    'name' => $a['displayName'] ?? $a['fullName'] ?? '',
                    'no' => $p['jersey'] ?? ($a['jersey'] ?? ''),
                    'pos' => $p['position']['abbreviation'] ?? ($a['position']['abbreviation'] ?? ''),
                    'starter' => (bool) ($p['starter'] ?? false),
                    'captain' => (bool) ($p['captain'] ?? false),
                ];
            }
            $players = array_values(array_filter($players, fn ($p) => $p['name'] !== ''));
            if ($players) {
                $out[] = ['team' => $r['team']['displayName'] ?? '', 'logo' => $r['team']['logo'] ?? '', 'formation' => $r['formation'] ?? '', 'players' => $players];
            }
        }

        if (!$out) {
            foreach (($j['boxscore']['players'] ?? []) as $teamBlock) {
                $seen = [];
                $players = [];
                foreach (($teamBlock['statistics'] ?? []) as $s) {
                    foreach (($s['athletes'] ?? []) as $a) {
                        $ath = $a['athlete'] ?? [];
                        $id = $ath['id'] ?? ($ath['displayName'] ?? '');
                        if (!$id || isset($seen[$id])) {
                            continue;
                        }
                        $seen[$id] = true;
                        $players[] = ['name' => $ath['displayName'] ?? '', 'no' => $ath['jersey'] ?? '', 'pos' => $ath['position']['abbreviation'] ?? '', 'starter' => (bool) ($a['starter'] ?? false)];
                    }
                }
                if ($players) {
                    $out[] = ['team' => $teamBlock['team']['displayName'] ?? '', 'logo' => $teamBlock['team']['logo'] ?? '', 'formation' => '', 'players' => $players];
                }
            }
        }

        return $out;
    }

    /**
     * Cricket scorecard from ESPN's "matchcards". The exact key names are not documented, so rows are found
     * by walking the structure and recognising batting / bowling / partnership rows by the fields they carry.
     * Returns one entry per innings; [] when nothing recognisable is present (the view then shows team totals only).
     */
    protected static function cricketCard(array $j): array
    {
        $innings = [];
        self::walkCards($j['matchcards'] ?? [], ['n' => null, 'team' => '', 'total' => '', 'extras' => ''], $innings);
        ksort($innings);

        return array_values(array_filter($innings, fn ($i) => $i['batting'] || $i['bowling'] || $i['partnerships']));
    }

    protected static function walkCards($node, array $ctx, array &$innings): void
    {
        if (!is_array($node)) {
            return;
        }
        if (array_is_list($node)) {
            foreach ($node as $child) {
                self::walkCards($child, $ctx, $innings);
            }

            return;
        }

        $lower = array_change_key_case($node, CASE_LOWER);
        foreach (['inningsnumber', 'innings', 'inning'] as $k) {
            if (isset($lower[$k]) && is_scalar($lower[$k]) && $lower[$k] !== '') {
                $ctx['n'] = (int) $lower[$k];
                break;
            }
        }
        foreach (['teamname', 'team'] as $k) {
            if (isset($lower[$k])) {
                $v = is_array($lower[$k]) ? ($lower[$k]['displayName'] ?? $lower[$k]['name'] ?? '') : $lower[$k];
                if (is_string($v) && $v !== '') {
                    $ctx['team'] = $v;
                    break;
                }
            }
        }
        foreach (['total', 'extras'] as $k) {
            if (isset($lower[$k]) && is_scalar($lower[$k]) && $lower[$k] !== '') {
                $ctx[$k] = (string) $lower[$k];
            }
        }

        $n = $ctx['n'] ?? 1;
        $innings[$n] ??= ['n' => $n, 'team' => $ctx['team'], 'total' => $ctx['total'], 'extras' => $ctx['extras'], 'batting' => [], 'bowling' => [], 'partnerships' => []];
        $inn = &$innings[$n];
        $inn['team'] = $inn['team'] ?: $ctx['team'];
        $inn['total'] = $ctx['total'] ?: $inn['total'];
        $inn['extras'] = $ctx['extras'] ?: $inn['extras'];

        // This node itself may be a row.
        if ($row = self::cardRow($node)) {
            $inn[$row['kind']][] = $row['data'];
            unset($inn);

            return;
        }
        unset($inn);

        foreach ($node as $child) {
            if (is_array($child)) {
                self::walkCards($child, $ctx, $innings);
            }
        }
    }

    /** Pulls a value by trying several key aliases (case-insensitive, dot paths allowed). */
    protected static function pick(array $row, array $aliases): string
    {
        $lower = array_change_key_case($row, CASE_LOWER);
        foreach ($aliases as $a) {
            $cur = $lower;
            foreach (explode('.', strtolower($a)) as $part) {
                $cur = is_array($cur) ? (array_change_key_case($cur, CASE_LOWER)[$part] ?? null) : null;
            }
            if (is_array($cur)) {
                $cur = $cur['text'] ?? $cur['displaytext'] ?? $cur['shorttext'] ?? $cur['displayvalue'] ?? null;
            }
            if ($cur !== null && $cur !== '' && is_scalar($cur)) {
                return (string) $cur;
            }
        }

        return '';
    }

    /** @return array{kind:string,data:array}|null */
    protected static function cardRow(array $row): ?array
    {
        $keys = array_keys(array_change_key_case($row, CASE_LOWER));
        $has = fn (array $names) => (bool) array_intersect($names, $keys);
        $name = self::pick($row, ['playerName', 'name', 'displayName', 'player.displayName', 'athlete.displayName', 'player.name']);

        if ($has(['partnershiprunsconceded']) || ($has(['partnershipruns', 'partnership']) && $has(['player1name', 'player1']))) {
            return ['kind' => 'partnerships', 'data' => [
                self::pick($row, ['wicketName', 'wicket']), self::pick($row, ['player1Name', 'player1.displayName']) . ' ' . self::pick($row, ['player1Runs']),
                self::pick($row, ['player2Name', 'player2.displayName']) . ' ' . self::pick($row, ['player2Runs']), self::pick($row, ['partnershipRuns', 'runs']), self::pick($row, ['partnershipOvers', 'overs']),
            ]];
        }

        if ($name !== '' && $has(['overs', 'maidens', 'conceded', 'economyrate', 'economy', 'wickets']) && !$has(['ballsfaced', 'dismissal'])) {
            return ['kind' => 'bowling', 'data' => [
                $name, self::pick($row, ['overs']), self::pick($row, ['maidens']), self::pick($row, ['conceded', 'runs']),
                self::pick($row, ['wickets']), self::pick($row, ['economyRate', 'economy']), self::pick($row, ['nbw', 'noBalls']),
            ]];
        }

        if ($name !== '' && $has(['ballsfaced', 'balls', 'fours', 'sixes', 'dismissal', 'strikerate', 'battedtype', 'isout'])) {
            $runs = self::pick($row, ['runs', 'score']);
            $balls = self::pick($row, ['ballsFaced', 'balls']);
            $sr = self::pick($row, ['strikeRate', 'sr']);
            if ($sr === '' && is_numeric($runs) && is_numeric($balls) && (float) $balls > 0) {
                $sr = number_format((float) $runs * 100 / (float) $balls, 2);
            }
            $dismissal = self::pick($row, ['dismissal', 'dismissalText', 'howOut', 'outDescription']);

            return ['kind' => 'batting', 'data' => [$name, $dismissal ?: 'not out', $runs, $balls, self::pick($row, ['fours', '4s']), self::pick($row, ['sixes', '6s']), $sr]];
        }

        return null;
    }

    // ---- Teams / roster ------------------------------------------------------

    public static function teams(?array $json): array
    {
        $raw = $json['sports'][0]['leagues'][0]['teams'] ?? ($json['teams'] ?? []);
        $out = [];
        foreach ($raw as $t) {
            $team = $t['team'] ?? $t;
            if (empty($team['id'])) {
                continue;
            }
            $out[] = [
                'id' => (string) $team['id'],
                'name' => $team['displayName'] ?? $team['name'] ?? '',
                'short' => $team['abbreviation'] ?? '',
                'logo' => $team['logos'][0]['href'] ?? '',
            ];
        }
        usort($out, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $out;
    }

    public static function roster(?array $json): array
    {
        $athletes = $json['athletes'] ?? [];
        $groups = [];
        $flat = [];
        foreach ($athletes as $a) {
            if (isset($a['items'])) { // NFL style: grouped by Offense / Defense / Special Teams
                $rows = array_map([self::class, 'player'], $a['items']);
                if ($rows) {
                    $groups[] = ['name' => $a['position'] ?? 'Players', 'players' => $rows];
                }
            } else {
                $flat[] = self::player($a);
            }
        }
        if ($flat) {
            $groups[] = ['name' => 'Squad', 'players' => $flat];
        }

        return $groups;
    }

    protected static function player(array $a): array
    {
        return [
            'name' => $a['displayName'] ?? $a['fullName'] ?? '',
            'no' => $a['jersey'] ?? '',
            'pos' => $a['position']['abbreviation'] ?? '',
            'age' => $a['age'] ?? '',
            'ht' => $a['displayHeight'] ?? '',
            'wt' => $a['displayWeight'] ?? '',
        ];
    }

    /** Compact outline of a JSON document (keys + list sizes) for the diagnostics page. */
    public static function outline($node, string $path = '', int $depth = 0, array &$lines = []): array
    {
        if (!is_array($node) || $depth > 3 || count($lines) > 400) {
            return $lines;
        }
        if (array_is_list($node)) {
            $lines[] = ($path ?: '$') . ' [] x' . count($node);
            if ($node) {
                self::outline($node[0], $path . '[0]', $depth + 1, $lines);
            }

            return $lines;
        }
        foreach ($node as $k => $v) {
            $p = ($path ? $path . '.' : '') . $k;
            $lines[] = $p . (is_array($v) ? (array_is_list($v) ? ' [] x' . count($v) : ' {}') : ' = ' . mb_strimwidth(is_bool($v) ? ($v ? 'true' : 'false') : (string) $v, 0, 50, '…'));
            self::outline($v, $p, $depth + 1, $lines);
        }

        return $lines;
    }
}
