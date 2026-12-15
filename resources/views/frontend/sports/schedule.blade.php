@extends('frontend.sports.layout')

@php $s = $league['slug']; $ck = $league['sport'] === 'cricket'; $nm = $ck ? $league['full'] : $league['name']; $liveN = count($groups['live']); @endphp
@section('title', $nm . ' Schedule')
@section('meta_title', \Illuminate\Support\Str::limit($nm . ' Schedule: Upcoming ' . ($ck ? 'Fixtures' : 'Games') . ', Dates & ' . ($ck ? 'Venues' : 'TV Channels'), 64, ''))
@section('meta_description', \Illuminate\Support\Str::limit('Full ' . $league['full'] . ' schedule with start times in ET, matchups and ' . ($ck ? 'venues' : 'where to watch') . '.', 158, ''))
@section('meta_keywords', strtolower($nm) . ' schedule, upcoming ' . strtolower($nm) . ($ck ? ' fixtures' : ' games'))
@section('active', $s)
@if (preg_match('/^cricket-\d+$/', $s))@section('robots', 'noindex, follow')@endif
@if ($liveN > 0)@section('is_live', '1')@endif

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $s) }}">{{ $nm }}</a> &rsaquo; <span>Schedule</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $nm, 'item' => url('/sports/' . $s)], ['name' => 'Schedule', 'item' => url('/sports/' . $s . '/schedule')]]])
@endpush

@section('page_body')
    <h1>{{ $nm }} Schedule</h1>
    <p class="sx-sub">Upcoming {{ $nm }} {{ $ck ? 'fixtures' : 'games' }}. All times are Eastern Time.</p>
    @include('frontend.sports.partials.leaguenav', ['act' => 'schedule'])

    @if (!$ok)
        <div class="sx-empty">The schedule is temporarily unavailable. Please try again shortly.</div>
    @elseif (!$groups['live'] && !$groups['upcoming'])
        <div class="sx-empty">No upcoming {{ $nm }} {{ $ck ? 'fixtures' : 'games' }} found. {{ $ck ? '' : 'The league may be in its offseason.' }}</div>
    @else
        @include('frontend.sports.partials.groups', ['groups' => ['live' => $groups['live'], 'upcoming' => $groups['upcoming'], 'final' => []], 'league' => $league])
    @endif
@endsection
