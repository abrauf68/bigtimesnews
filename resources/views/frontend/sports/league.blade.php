@extends('frontend.sports.layout')

@php
    $SR = \App\Services\Sports\SportsRegistry::class;
    $s = $league['slug']; $nm = $league['name'];
    $isCk = $league['sport'] === 'cricket';
    $terms = $SR::terms($league);
    $liveN = count($groups['live']);
    $label = $isCk ? 'Live Score, Schedule & Results' : 'Scores, Schedule & ' . (($league['standings'] ?? false) ? 'Standings' : 'Results');
    $full = $isCk ? $league['full'] : $nm;
@endphp

@section('title', $full . ' ' . $label)
@section('meta_title', \Illuminate\Support\Str::limit($full . ' ' . $label . ($liveN ? ' (Live)' : ''), 64, ''))
@section('meta_description', \Illuminate\Support\Str::limit('Live ' . $full . ' ' . ($isCk ? 'scorecards, ball-by-ball commentary' : 'scores') . ', ' . ($isCk ? 'fixtures and results' : 'today\'s games, recent results and upcoming schedule') . '. ' . (($league['standings'] ?? false) ? ($isCk ? 'Points table and squads' : 'Standings') . ', ' : '') . strtolower($terms['scorecard']) . ' and ' . strtolower($terms['commentary']) . ' updated every 30 seconds.', 158, ''))
@section('meta_keywords', strtolower($full) . ' live score, ' . strtolower($full) . ' schedule, ' . strtolower($full) . ($isCk ? ' scorecard, points table' : ' standings'))
@section('active', $s)
@if ($single || preg_match('/^cricket-\d+$/', $s))@section('robots', 'noindex, follow')@endif
@if ($liveN > 0)@section('is_live', '1')@endif

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $league['sport']) }}">{{ config('sports.sports.' . $league['sport'] . '.name') }}</a> &rsaquo; <span>{{ $full }}</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $full, 'item' => url('/sports/' . $s)]]])
    @php
        $ldEvents = array_slice(array_merge($groups['live'], $groups['upcoming'], $groups['final']), 0, 12);
    @endphp
    @if ($ldEvents && !$single)
        <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'CollectionPage', 'name' => $full . ' ' . $label, 'url' => url('/sports/' . $s), 'about' => ['@type' => 'SportsOrganization', 'name' => $full, 'sport' => $league['sport']], 'mainEntity' => ['@type' => 'ItemList', 'itemListElement' => array_map(fn ($e, $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'url' => $SR::matchUrl($s, $e), 'name' => $e['name']], $ldEvents, array_keys($ldEvents))], 'isPartOf' => ['@type' => 'WebSite', 'name' => config('site.name'), 'url' => url('/')]], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    @endif
@endpush

@section('page_body')
    <h1>{{ $full }} {{ $single ? 'Scores for ' . $single->format('F j, Y') : ($isCk ? 'Live Score & Results' : 'Scores & Schedule') }}</h1>
    <p class="sx-sub">
        @if ($liveN)<strong style="color:var(--sx-live)">{{ $liveN }} {{ \Illuminate\Support\Str::plural($isCk ? 'match' : 'game', $liveN) }} live now.</strong>@endif
        {{ count($groups['upcoming']) }} upcoming, {{ count($groups['final']) }} {{ $isCk ? 'completed' : 'recent' }}. Tap {{ $isCk ? 'a match' : 'a game' }} for the {{ strtolower($terms['scorecard']) }}, {{ strtolower($terms['commentary']) }} and {{ strtolower($terms['squad']) }}.
    </p>

    @include('frontend.sports.partials.leaguenav', ['act' => 'scores'])
    @unless ($isCk)@include('frontend.sports.partials.datestrip', ['single' => $single])@endunless

    @if (!$ok)
        <div class="sx-empty">Live data is temporarily unavailable. Please try again in a minute.</div>
    @elseif (!$groups['live'] && !$groups['upcoming'] && !$groups['final'])
        <div class="sx-empty">No {{ $full }} {{ $isCk ? 'matches' : 'games' }} {{ $single ? 'on this date' : 'right now' }}. {{ $isCk ? 'Check the schedule tab or another series.' : 'The league may be in its offseason.' }}</div>
    @else
        @include('frontend.sports.partials.groups', ['groups' => $groups, 'league' => $league])
    @endif

    <div class="sx-seo">
        <h2>{{ $full }} {{ $isCk ? 'matches' : 'games' }} today</h2>
        @if (!empty($league['about']))<p>{{ $league['about'] }}</p>@endif
        <p>Follow every {{ $full }} {{ $isCk ? 'match' : 'game' }} with live scores, start times in Eastern Time and TV channels where available. Use the tabs for the {{ $isCk ? 'points table, schedule and squads' : (($league['standings'] ?? false) ? 'standings, full schedule and team rosters' : 'full schedule and team rosters') }}.</p>
    </div>
@endsection
