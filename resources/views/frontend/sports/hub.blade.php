@extends('frontend.sports.layout')

@php
    $SR = \App\Services\Sports\SportsRegistry::class;
    $staticNames = collect($sport ? $SR::leagues($sport['slug']) : $SR::leagues())->pluck('name')->all();
    $names = $sport ? ($sport['slug'] === 'cricket' ? 'international and league cricket' : implode(', ', $staticNames)) : implode(', ', $staticNames) . ' and cricket';
    $title = $sport ? $sport['long'] . ' Live Scores, Schedules & Results' : 'Live Sports Scores, Schedules & Standings';
    $desc = $sport
        ? 'Live ' . strtolower($sport['long']) . ' scores, fixtures, results and ' . strtolower($sport['terms']['commentary']) . ' for ' . $names . '. Updated every 30 seconds. Times in ET.'
        : 'Live scores, schedules, standings and play-by-play for ' . $names . '. Updated every 30 seconds, with times in Eastern Time.';
@endphp

@section('title', $title)
@section('meta_title', \Illuminate\Support\Str::limit($title, 62, ''))
@section('meta_description', \Illuminate\Support\Str::limit($desc, 158, ''))
@section('meta_keywords', 'live scores, ' . strtolower($names) . ', schedule, standings, results')
@section('active', $sport ? $sport['slug'] : 'hub')
@if ($liveCount > 0)@section('is_live', '1')@endif

@section('breadcrumb')
    <a href="{{ route('frontend.home') }}">Home</a> &rsaquo;
    @if ($sport)<a href="{{ url('/sports') }}">Sports</a> &rsaquo; <span>{{ $sport['name'] }}</span>@else<span>Sports</span>@endif
@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => array_filter([
        ['name' => 'Sports', 'item' => url('/sports')],
        $sport ? ['name' => $sport['name'], 'item' => url('/sports/' . $sport['slug'])] : null,
    ])])
@endpush

@section('page_body')
    <h1>{{ $title }}</h1>
    <p class="sx-sub">
        @if ($liveCount > 0)<strong style="color:var(--sx-live)">{{ $liveCount }} {{ \Illuminate\Support\Str::plural($sport && $sport['slug'] === 'cricket' ? 'match' : 'game', $liveCount) }} live right now.</strong>@else Nothing is live at this moment.@endif
        Scores for {{ $names }}, updated automatically. Open any {{ $sport && $sport['slug'] === 'cricket' ? 'match' : 'game' }} for the {{ strtolower($sport['terms']['scorecard'] ?? 'box score or scorecard') }}, {{ strtolower($sport['terms']['commentary'] ?? 'commentary') }} and {{ strtolower($sport['terms']['squad'] ?? 'squads') }}.
    </p>

    @php $any = false; @endphp
    @foreach ($sections as $slug => $sec)
        @continue($sec['count'] < 1)
        @php
            $any = true;
            $isCk = $sec['league']['sport'] === 'cricket';
            $flat = array_merge($sec['groups']['live'], $sec['groups']['upcoming'], $sec['groups']['final']);
            $liveN = count($sec['groups']['live']);
        @endphp
        <div class="sx-sec">
            <h2><a href="{{ url('/sports/' . $slug) }}">{{ $isCk ? $sec['league']['full'] : $sec['league']['name'] }}</a>@if ($liveN)<span class="tag">{{ $liveN }} live</span>@endif</h2>
            <a class="more" href="{{ url('/sports/' . $slug) }}">All {{ $isCk ? 'matches' : 'scores' }} &rsaquo;</a>
        </div>
        <div class="sx-grid">
            @foreach (array_slice($flat, 0, $isCk ? 3 : 6) as $e)
                @include('frontend.sports.partials.event', ['e' => $e, 'league' => $sec['league'], 'ls' => $slug])
            @endforeach
        </div>
    @endforeach

    @unless ($any)
        <div class="sx-empty">No games to show right now. Pick a league above for its schedule and results.</div>
    @endunless

    <div class="sx-seo">
        <h2>Live scores, standings and schedules</h2>
        <p>Big Times News covers the NFL, NBA, MLB, NHL, college football, MLS, the Premier League, the Champions League and cricket, from international Tests, ODIs and T20Is to the IPL and other franchise leagues. Every game page has the live score, box score or scorecard, play-by-play or ball-by-ball commentary and team lineups, and each league has its own standings, schedule and rosters.</p>
    </div>
@endsection
