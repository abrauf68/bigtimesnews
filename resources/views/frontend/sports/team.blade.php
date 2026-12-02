@extends('frontend.sports.layout')

@php $s = $league['slug']; $ck = $league['sport'] === 'cricket'; $nm = $ck ? $league['full'] : $league['name']; $tn = $team['name']; @endphp
@section('title', $tn . ' ' . ($ck ? 'Squad' : 'Roster'))
@section('meta_title', \Illuminate\Support\Str::limit($tn . ' ' . ($ck ? 'Squad' : 'Roster') . ': Players, Numbers & Positions', 64, ''))
@section('meta_description', \Illuminate\Support\Str::limit('Full ' . $tn . ' ' . ($ck ? 'squad' : 'roster') . ' in the ' . $league['full'] . ' with jersey numbers, positions' . ($ck ? '' : ', age, height and weight') . '.', 158, ''))
@section('meta_keywords', strtolower($tn) . ' roster, ' . strtolower($tn) . ' players, ' . strtolower($tn) . ' squad')
@section('active', $s)
@section('robots', 'noindex, follow')

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $s) }}">{{ $nm }}</a> &rsaquo; <a href="{{ url('/sports/' . $s . '/teams') }}">Teams</a> &rsaquo; <span>{{ $tn }}</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $nm, 'item' => url('/sports/' . $s)], ['name' => $tn, 'item' => \App\Services\Sports\SportsRegistry::teamUrl($s, $team)]]])
    <script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'SportsTeam', 'name' => $tn, 'sport' => $league['sport'], 'logo' => $team['logo'] ?: null, 'url' => \App\Services\Sports\SportsRegistry::teamUrl($s, $team)], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
@endpush

@section('page_body')
    <h1 style="display:flex;align-items:center;gap:.8rem">@include('frontend.sports.partials.logo', ['src' => $team['logo'], 'name' => $tn, 'short' => '', 'size' => 52]) {{ $tn }} {{ $ck ? 'Squad' : 'Roster' }}</h1>
    <p class="sx-sub">{{ $tn }} in the {{ $league['full'] }}.{{ $team['record'] ? ' Record: ' . $team['record'] . '.' : '' }}{{ $team['standing'] ? ' ' . $team['standing'] . '.' : '' }}</p>

    @if (!$groups)
        <div class="sx-empty">No {{ $ck ? 'squad' : 'roster' }} data is available for this team right now.</div>
    @else
        @foreach ($groups as $g)
            <div class="sx-cap">{{ $g['name'] }}<small>{{ count($g['players']) }} players</small></div>
            <div class="sx-tw">
                <table class="sx-t">
                    <thead><tr><th>Player</th><th>#</th><th>Pos</th>@unless ($ck)<th>Age</th><th>Ht</th><th>Wt</th>@endunless</tr></thead>
                    <tbody>
                        @foreach ($g['players'] as $p)
                            <tr><td class="tn">{{ $p['name'] }}</td><td>{{ $p['no'] !== '' ? $p['no'] : '-' }}</td><td>{{ $p['pos'] ?: '-' }}</td>@unless ($ck)<td>{{ $p['age'] ?: '-' }}</td><td>{{ $p['ht'] ?: '-' }}</td><td>{{ $p['wt'] ?: '-' }}</td>@endunless</tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
    <p><a href="{{ url('/sports/' . $s . '/teams') }}" style="color:var(--sx-accent);font-weight:700">&lsaquo; All {{ $nm }} teams</a></p>
@endsection
