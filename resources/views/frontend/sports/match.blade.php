@extends('frontend.sports.layout')

@php
    $SR = \App\Services\Sports\SportsRegistry::class;
    $s = $league['slug']; $ck = $league['sport'] === 'cricket';
    $nm = $ck ? $league['full'] : $league['name'];
    $h = $event['home']; $a = $event['away'];
    $state = $event['state'];
    $tzl = config('sports.timezone_label', 'ET');
    $dateText = $event['date'] ? $event['date']->format('F j, Y') : '';
    $timeText = $event['date'] ? $event['date']->format('g:i A') . ' ' . $tzl : '';
    $tabLabel = ['overview' => 'Overview', 'scorecard' => $terms['scorecard'], 'commentary' => $terms['commentary'], 'squad' => $terms['squad']];
    $base = $SR::matchUrl($s, $event);
    $vs = $a['name'] . ' vs ' . $h['name'];
    $result = $ck ? $event['summary'] : '';
    $noRes = in_array(strtolower($result), ['', 'final', 'live', 'in progress'], true);

    if ($state === 'post') {
        $base_title = ($ck ? $vs . ($noRes ? '' : ': ' . $result) : $a['name'] . ' ' . $a['score'] . ', ' . $h['name'] . ' ' . $h['score']) . ' (Final)';
        if ($ck) { $base_title = $vs . ' Scorecard' . ($noRes ? '' : ': ' . $result); }
    } elseif ($state === 'in') {
        $base_title = $vs . ' Live Score';
    } else {
        $base_title = $vs . ' Preview & Start Time';
    }
    $title = $base_title . ($tab === 'overview' ? '' : ' | ' . $tabLabel[$tab]);

    $descBase = match (true) {
        $state === 'post' => ($ck ? "{$vs}: " . ($noRes ? 'match completed' : $result) : "Final score: {$a['name']} {$a['score']}, {$h['name']} {$h['score']}") . ($dateText ? " on $dateText" : '') . '. ',
        $state === 'in' => "Live score and updates for {$vs}" . ($event['detail'] ? " ({$event['detail']})" : '') . '. ',
        default => "{$vs} starts" . ($timeText ? " $dateText at $timeText" : '') . ($event['venue'] ? " at {$event['venue']}" : '') . '. ',
    };
    $desc = $descBase . ucfirst(strtolower($terms['scorecard'])) . ', ' . strtolower($terms['commentary']) . ' and ' . strtolower($terms['squad']) . " for this {$nm} " . ($ck ? 'match' : 'game') . '.';
@endphp

@section('title', $base_title)
@section('meta_title', \Illuminate\Support\Str::limit($title, 68, ''))
@section('meta_description', \Illuminate\Support\Str::limit($desc, 158, ''))
@section('meta_keywords', strtolower($a['name'] . ', ' . $h['name'] . ', ' . $nm . ' live score, ' . $terms['scorecard']))
@section('og_type', 'article')
@section('active', $s)
@section('robots', 'noindex, follow')
@if ($state === 'in')@section('is_live', '1')@endif
@if ($h['logo'])@section('og_image', $h['logo'])@endif

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $s) }}">{{ $nm }}</a> &rsaquo; <span>{{ $vs }}</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $nm, 'item' => url('/sports/' . $s)], ['name' => $vs, 'item' => $base]]])
    @php
        $status = stripos($event['long_detail'], 'postpone') !== false ? 'EventPostponed' : (stripos($event['long_detail'], 'cancel') !== false || stripos($event['long_detail'], 'abandon') !== false ? 'EventCancelled' : 'EventScheduled');
        $ld = array_filter([
            '@context' => 'https://schema.org', '@type' => 'SportsEvent',
            'name' => $vs, 'url' => $base, 'sport' => $league['sport'],
            'startDate' => $event['date']?->toIso8601String(),
            'eventStatus' => 'https://schema.org/' . $status,
            'eventAttendanceMode' => 'https://schema.org/OfflineEventAttendanceMode',
            'location' => $event['venue'] ? array_filter(['@type' => 'Place', 'name' => $event['venue'], 'address' => $event['city'] ?: $event['venue']]) : null,
            'homeTeam' => ['@type' => 'SportsTeam', 'name' => $h['name'], 'logo' => $h['logo'] ?: null],
            'awayTeam' => ['@type' => 'SportsTeam', 'name' => $a['name'], 'logo' => $a['logo'] ?: null],
            'description' => $desc,
        ]);
    @endphp
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('page_body')
    <h1 style="font-size:1.15rem;font-weight:700;color:var(--sx-muted);margin-bottom:.4rem">{{ $title }}</h1>

    <div class="sx-hero">
        <div class="top"><span>{{ $league['full'] }}{{ $event['headline'] ? ' · ' . $event['headline'] : '' }}</span><a href="{{ url('/sports/' . $s) }}">All {{ $ck ? 'matches' : 'scores' }} &rsaquo;</a></div>
        <div class="row">
            @foreach ([$a, $h] as $idx => $t)
                @if ($idx === 1)
                    <div class="mid">
                        @if (!$ck)
                            @if ($state !== 'pre')<div class="big">{{ $a['score'] }}<i>-</i>{{ $h['score'] }}</div>@else<div class="big" style="opacity:.6">vs</div>@endif
                        @else
                            <div class="big" style="opacity:.55;font-size:1.4rem">vs</div>
                        @endif
                        <span class="stt {{ $state === 'in' ? 'live' : '' }}">@if ($state === 'in')Live{{ $event['detail'] && !$ck ? ' · ' . $event['detail'] : '' }}@elseif ($state === 'post'){{ $ck ? 'Result' : ($event['detail'] ?: 'Final') }}@else{{ $dateText }} · {{ $timeText }}@endif</span>
                    </div>
                @endif
                @php
                    $main = $t['score']; $rest = '';
                    if ($ck && preg_match('/^([^(]+?)\s*(\(.*)$/', (string) $t['score'], $mm)) { $main = trim($mm[1]); $rest = $mm[2]; }
                @endphp
                <div class="side {{ $idx === 1 ? 'r' : '' }}">
                    @include('frontend.sports.partials.logo', ['src' => $t['logo'], 'name' => $t['name'], 'short' => $t['short'], 'size' => 72])
                    <div>
                        <b>{{ $t['name'] }}</b>
                        @if ($t['record'])<small>{{ $t['record'] }}</small>@endif
                        @if ($ck && $state !== 'pre' && $t['score'] !== '')<div class="ckscore">{{ $main }}@if ($rest)<small>{{ $rest }}</small>@endif</div>@endif
                    </div>
                </div>
            @endforeach
        </div>
        @if ($ck && $state !== 'pre' && !$noRes)<div class="res">{{ $result }}</div>@endif
        @if (!$ck && $state !== 'pre' && ($a['line'] || $h['line']))
            <table>
                <thead><tr><th>Team</th>@foreach ($a['line'] as $i => $_)<th>{{ $i + 1 }}</th>@endforeach<th>T</th></tr></thead>
                <tbody>@foreach ([$a, $h] as $t)<tr><td>{{ $t['short'] ?: $t['name'] }}</td>@foreach ($t['line'] as $v)<td>{{ $v }}</td>@endforeach<td>{{ $t['score'] }}</td></tr>@endforeach</tbody>
            </table>
        @endif
        <div class="meta">{{ $dateText }}{{ $timeText ? ' · ' . $timeText : '' }}{{ $event['venue'] ? ' · ' . $event['venue'] : '' }}{{ $event['city'] ? ', ' . $event['city'] : '' }}</div>
    </div>

    <nav class="sx-tabs" aria-label="Match sections">
        @foreach ($tabs as $tb)<a href="{{ $SR::matchUrl($s, $event, $tb) }}" class="{{ $tab === $tb ? 'on' : '' }}">{{ $tabLabel[$tb] }}</a>@endforeach
    </nav>

    @if ($tab === 'overview')
        @if ($m['article']['headline'])
            <div class="sx-panel" style="margin-bottom:1rem"><h2>{{ $m['article']['headline'] }}</h2>@if ($m['article']['description'])<p style="margin:.4rem 0 0;line-height:1.65">{{ $m['article']['description'] }}</p>@endif</div>
        @endif

        <p class="sx-sub" style="max-width:none">
            @if ($state === 'post')
                {{ $a['name'] }} and {{ $h['name'] }} met in the {{ $nm }}{{ $dateText ? ' on ' . $dateText : '' }}{{ $event['venue'] ? ' at ' . $event['venue'] : '' }}.
                @if ($ck && !$noRes) {{ $result }}.@elseif (!$ck && ($a['winner'] || $h['winner'])) {{ $a['winner'] ? $a['name'] : $h['name'] }} won {{ $a['winner'] ? $a['score'] . '-' . $h['score'] : $h['score'] . '-' . $a['score'] }}.@endif
            @elseif ($state === 'in')
                {{ $a['name'] }} and {{ $h['name'] }} are playing now{{ $event['venue'] ? ' at ' . $event['venue'] : '' }}. This page updates by itself.
            @else
                {{ $a['name'] }} take on {{ $h['name'] }}{{ $dateText ? ' on ' . $dateText . ' at ' . $timeText : '' }}{{ $event['venue'] ? ' at ' . $event['venue'] . ($event['city'] ? ' in ' . $event['city'] : '') : '' }}.
                @if ($event['broadcast']) Watch on {{ implode(', ', array_slice($event['broadcast'], 0, 3)) }}.@endif
            @endif
        </p>

        <div class="sx-cols">
            <div class="sx-panel">
                <h2>{{ $ck ? 'Match info' : 'Game info' }}</h2>
                @php
                    $info = ['Date' => $dateText . ($timeText ? ', ' . $timeText : ''), 'Venue' => $event['venue'] ? $event['venue'] . ($event['city'] ? ', ' . $event['city'] : '') : ''] + $m['info'];
                    if ($event['broadcast']) { $info['TV'] = implode(', ', $event['broadcast']); }
                    foreach (($m['notes'] ?? []) as $i => $n) { $info[$i === 0 ? 'Notes' : 'Note ' . ($i + 1)] = $n; }
                @endphp
                <dl class="sx-kv">@foreach (array_filter($info) as $k => $v)<dt>{{ $k }}</dt><dd>{{ $v }}</dd>@endforeach</dl>
            </div>
            @if ($m['leaders'])
                <div class="sx-panel">
                    <h2>{{ $ck ? 'Top performers' : 'Game leaders' }}</h2>
                    <dl class="sx-kv">@foreach ($m['leaders'] as $l)<dt>{{ $l['team'] }} · {{ $l['category'] }}</dt><dd>{{ $l['player'] }} <span style="color:var(--sx-muted);font-weight:500">{{ $l['value'] }}</span></dd>@endforeach</dl>
                </div>
            @endif
        </div>

        @if ($m['scoring'])
            <div class="sx-cap">Scoring summary</div>
            <ul class="sx-feed">@foreach ($m['scoring'] as $p)<li class="sc"><span class="tmx">{{ $p['time'] }}</span><span class="tx">{{ $p['text'] }}{{ $p['score'] ? ' (' . $p['score'] . ')' : '' }}</span></li>@endforeach</ul>
        @endif

        @if ($m['commentary'])
            <div class="sx-cap">Latest {{ strtolower($terms['commentary']) }}<small><a href="{{ $SR::matchUrl($s, $event, 'commentary') }}" style="color:var(--sx-accent)">Full {{ strtolower($terms['commentary']) }} &rsaquo;</a></small></div>
            <ul class="sx-feed">@foreach (array_slice($m['commentary'], 0, 6) as $c)<li class="{{ !empty($c['score']) ? 'sc' : '' }}"><span class="tmx">{{ $c['time'] }}</span><span class="tx">{{ $c['text'] }}</span></li>@endforeach</ul>
        @endif

    @elseif ($tab === 'scorecard')
        @if ($ck)
            @foreach ($m['cricket'] as $inn)
                <div class="sx-cap">{{ $inn['team'] ?: 'Innings ' . $inn['n'] }} · Innings {{ $inn['n'] }}<small>{{ $inn['total'] }}{{ $inn['extras'] ? ' · Extras ' . $inn['extras'] : '' }}</small></div>
                @if ($inn['batting'])
                    <div class="sx-tw"><table class="sx-t"><thead><tr><th>Batter</th><th style="text-align:left">Dismissal</th><th>R</th><th>B</th><th>4s</th><th>6s</th><th>SR</th></tr></thead><tbody>
                        @foreach ($inn['batting'] as $r)<tr><td class="tn">{{ $r[0] }}</td><td class="dim">{{ $r[1] }}</td><td class="strong">{{ $r[2] }}</td><td>{{ $r[3] }}</td><td>{{ $r[4] }}</td><td>{{ $r[5] }}</td><td>{{ $r[6] }}</td></tr>@endforeach
                    </tbody></table></div>
                @endif
                @if ($inn['bowling'])
                    <div class="sx-tw"><table class="sx-t"><thead><tr><th>Bowler</th><th>O</th><th>M</th><th>R</th><th>W</th><th>Econ</th><th>NB/WD</th></tr></thead><tbody>
                        @foreach ($inn['bowling'] as $r)<tr><td class="tn">{{ $r[0] }}</td><td>{{ $r[1] }}</td><td>{{ $r[2] }}</td><td>{{ $r[3] }}</td><td class="strong">{{ $r[4] }}</td><td>{{ $r[5] }}</td><td>{{ $r[6] }}</td></tr>@endforeach
                    </tbody></table></div>
                @endif
                @if ($inn['partnerships'])
                    <div class="sx-tw"><table class="sx-t"><thead><tr><th>Wicket</th><th style="text-align:left">Batters</th><th></th><th>Runs</th><th>Overs</th></tr></thead><tbody>
                        @foreach ($inn['partnerships'] as $r)<tr><td class="tn">{{ $r[0] }}</td><td class="dim">{{ $r[1] }}</td><td class="dim">{{ $r[2] }}</td><td class="strong">{{ $r[3] }}</td><td>{{ $r[4] }}</td></tr>@endforeach
                    </tbody></table></div>
                @endif
            @endforeach
        @endif

        @foreach ($m['box'] as $tb)
            <div class="sx-cap">@include('frontend.sports.partials.logo', ['src' => $tb['logo'], 'name' => $tb['team'], 'short' => '', 'size' => 26]) {{ $tb['team'] }}</div>
            @foreach ($tb['tables'] as $t)
                <div class="sx-tw">
                    <table class="sx-t">
                        <thead><tr><th>{{ $t['title'] }}</th>@foreach ($t['labels'] as $lb)<th>{{ $lb }}</th>@endforeach</tr></thead>
                        <tbody>
                            @foreach ($t['rows'] as $r)<tr><td class="tn">{{ $r['name'] }}{{ $r['pos'] ? ' · ' . $r['pos'] : '' }}</td>@foreach ($r['stats'] as $v)<td>{{ $v }}</td>@endforeach</tr>@endforeach
                            @if ($t['totals'])<tr><td class="tn">Totals</td>@foreach ($t['totals'] as $v)<td class="strong">{{ $v }}</td>@endforeach</tr>@endif
                        </tbody>
                    </table>
                </div>
            @endforeach
        @endforeach

        @if ($m['teamStats'] && $m['teamStats']['rows'])
            <div class="sx-cap">Team stats</div>
            <div class="sx-tw"><table class="sx-t"><thead><tr><th>Stat</th><th>{{ $m['teamStats']['a'] }}</th><th>{{ $m['teamStats']['b'] }}</th></tr></thead><tbody>
                @foreach ($m['teamStats']['rows'] as $r)<tr><td class="tn">{{ $r['label'] }}</td><td>{{ $r['a'] }}</td><td>{{ $r['b'] }}</td></tr>@endforeach
            </tbody></table></div>
        @endif

    @elseif ($tab === 'commentary')
        <ul class="sx-feed">
            @foreach ($m['commentary'] as $c)
                <li class="{{ !empty($c['score']) ? 'sc' : '' }}"><span class="tmx">{{ $c['time'] }}</span><span class="tx">{{ $c['text'] }}@if (!empty($c['tally'])) <em style="color:var(--sx-muted);font-weight:500">({{ $c['tally'] }})</em>@endif</span></li>
            @endforeach
        </ul>

    @elseif ($tab === 'squad')
        <div class="sx-cols">
            @foreach ($m['squads'] as $sq)
                <div>
                    <div class="sx-cap" style="margin-top:0">@include('frontend.sports.partials.logo', ['src' => $sq['logo'], 'name' => $sq['team'], 'short' => '', 'size' => 26]) {{ $sq['team'] }}{{ $sq['formation'] ? ' (' . $sq['formation'] . ')' : '' }}</div>
                    <div class="sx-tw"><table class="sx-t"><thead><tr><th>Player</th><th>#</th><th>Pos</th></tr></thead><tbody>
                        @foreach ($sq['players'] as $p)<tr><td class="tn">{{ $p['name'] }}{{ !empty($p['captain']) ? ' (c)' : '' }}{{ $p['starter'] ? ' ★' : '' }}</td><td>{{ $p['no'] !== '' ? $p['no'] : '-' }}</td><td>{{ $p['pos'] ?: '-' }}</td></tr>@endforeach
                    </tbody></table></div>
                </div>
            @endforeach
        </div>
    @endif

    <p style="margin-top:1.4rem"><a href="{{ url('/sports/' . $s) }}" style="color:var(--sx-accent);font-weight:700">&lsaquo; All {{ $nm }} {{ $ck ? 'matches' : 'scores' }}</a>@if ($league['standings'] ?? false) &nbsp;·&nbsp; <a href="{{ url('/sports/' . $s . '/standings') }}" style="color:var(--sx-accent);font-weight:700">{{ $ck ? 'Points table' : 'Standings' }}</a>@endif</p>
@endsection
