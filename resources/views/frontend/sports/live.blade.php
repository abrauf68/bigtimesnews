@extends('frontend.sports.layout')

@section('title', 'Live Scores Right Now')
@section('meta_title', 'Live Sports Scores Right Now: NFL, NBA, MLB, NHL, Soccer, Cricket')
@section('meta_description', 'Every game that is live right now across the NFL, NBA, MLB, NHL, college football, soccer and cricket, with scores updating every 30 seconds.')
@section('meta_keywords', 'live scores, live games, scores now')
@section('active', 'live')
@if ($liveCount > 0)@section('is_live', '1')@endif

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <span>Live</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => 'Live Scores', 'item' => url('/sports/live')]]])
@endpush

@section('page_body')
    <h1>Live Scores Right Now</h1>
    <p class="sx-sub">{{ $liveCount > 0 ? $liveCount . ' ' . \Illuminate\Support\Str::plural('game', $liveCount) . ' in progress across all leagues. This page refreshes by itself.' : 'No games are in progress right now. See what starts next on the sports home page.' }}</p>
    @php $any = false; @endphp
    @foreach ($sections as $slug => $sec)
        @continue(!$sec['groups']['live'])
        @php $any = true; @endphp
        <div class="sx-sec"><h2><a href="{{ url('/sports/' . $slug) }}">{{ $sec['league']['sport'] === 'cricket' ? $sec['league']['full'] : $sec['league']['name'] }}</a><span class="tag">Live</span></h2></div>
        <div class="sx-grid">@foreach ($sec['groups']['live'] as $e)@include('frontend.sports.partials.event', ['e' => $e, 'league' => $sec['league'], 'ls' => $slug])@endforeach</div>
    @endforeach
    @unless ($any)<div class="sx-empty">Nothing live right now. <a href="{{ url('/sports') }}" style="color:var(--sx-accent);font-weight:700">See today's games &rsaquo;</a></div>@endunless
@endsection
