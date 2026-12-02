@extends('frontend.sports.layout')

@php $s = $league['slug']; $ck = $league['sport'] === 'cricket'; $nm = $ck ? $league['full'] : $league['name']; @endphp
@section('title', $nm . ' Teams & ' . ($ck ? 'Squads' : 'Rosters'))
@section('meta_title', \Illuminate\Support\Str::limit($nm . ' Teams: Full List of ' . ($ck ? 'Squads & Players' : 'Rosters & Players'), 64, ''))
@section('meta_description', \Illuminate\Support\Str::limit('Every ' . $league['full'] . ' team with its ' . ($ck ? 'squad' : 'roster') . ', player numbers and positions.', 158, ''))
@section('meta_keywords', strtolower($nm) . ' teams, ' . strtolower($nm) . ($ck ? ' squads' : ' rosters') . ', ' . strtolower($nm) . ' players')
@section('active', $s)
@section('robots', 'noindex, follow')

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $s) }}">{{ $nm }}</a> &rsaquo; <span>Teams</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $nm, 'item' => url('/sports/' . $s)], ['name' => 'Teams', 'item' => url('/sports/' . $s . '/teams')]]])
@endpush

@section('page_body')
    <h1>{{ $nm }} Teams & {{ $ck ? 'Squads' : 'Rosters' }}</h1>
    <p class="sx-sub">Choose a team to see its full {{ $ck ? 'squad' : 'roster' }}.</p>
    @include('frontend.sports.partials.leaguenav', ['act' => 'teams'])

    @if (!$ok || !$teams)
        <div class="sx-empty">The team list is not available right now. Please try again shortly.</div>
    @else
        <div class="sx-grid" style="grid-template-columns:repeat(auto-fill,minmax(220px,1fr))">
            @foreach ($teams as $t)
                <div class="sx-card" style="padding:.7rem .9rem">
                    <a class="sx-cover" href="{{ \App\Services\Sports\SportsRegistry::teamUrl($s, $t) }}" aria-label="{{ $t['name'] }}"></a>
                    <div class="sx-tm" style="padding:0">
                        @include('frontend.sports.partials.logo', ['src' => $t['logo'], 'name' => $t['name'], 'short' => $t['short'] ?? '', 'size' => 36])
                        <span class="nm">{{ $t['name'] }}</span>
                    </div>
                </div>
            @endforeach
        </div>
    @endif
@endsection
