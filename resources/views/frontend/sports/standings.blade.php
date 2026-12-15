@extends('frontend.sports.layout')

@php $s = $league['slug']; $ck = $league['sport'] === 'cricket'; $nm = $ck ? $league['full'] : $league['name']; @endphp
@section('title', $nm . ($ck ? ' Points Table' : ' Standings'))
@section('meta_title', \Illuminate\Support\Str::limit($nm . ($ck ? ' Points Table & Team Rankings' : ' Standings ' . now(config('sports.timezone'))->format('Y') . ': Table, Records & Rankings'), 64, ''))
@section('meta_description', \Illuminate\Support\Str::limit('Current ' . $league['full'] . ($ck ? ' points table with matches played, wins, losses, points and net run rate.' : ' standings with wins, losses, points and rankings for every team.') . ' Updated automatically.', 158, ''))
@section('meta_keywords', strtolower($nm) . ($ck ? ' points table, ' . strtolower($nm) . ' standings' : ' standings, ' . strtolower($nm) . ' table, ' . strtolower($nm) . ' rankings'))
@section('active', $s)
@if (preg_match('/^cricket-\d+$/', $s))@section('robots', 'noindex, follow')@endif

@section('breadcrumb')<a href="{{ route('frontend.home') }}">Home</a> &rsaquo; <a href="{{ url('/sports') }}">Sports</a> &rsaquo; <a href="{{ url('/sports/' . $s) }}">{{ $nm }}</a> &rsaquo; <span>{{ $ck ? 'Points Table' : 'Standings' }}</span>@endsection

@push('schema')
    @include('frontend.sports.partials.crumbs-schema', ['crumbs' => [['name' => 'Sports', 'item' => url('/sports')], ['name' => $nm, 'item' => url('/sports/' . $s)], ['name' => $ck ? 'Points Table' : 'Standings', 'item' => url('/sports/' . $s . '/standings')]]])
@endpush

@section('page_body')
    <h1>{{ $nm }} {{ $ck ? 'Points Table' : 'Standings' }}</h1>
    <p class="sx-sub">The current {{ $league['full'] }} {{ $ck ? 'points table' : 'table' }} with each team's record and key stats.</p>
    @include('frontend.sports.partials.leaguenav', ['act' => 'standings'])

    @if (!$ok || !$groups)
        <div class="sx-empty">{{ $ck ? 'No points table is published for this series (bilateral tours usually have none).' : 'Standings are not available right now. They may be between seasons or the data source is busy.' }}</div>
    @else
        @foreach ($groups as $g)
            <div class="sx-cap">{{ $g['name'] }}</div>
            <div class="sx-tw">
                <table class="sx-t">
                    <thead><tr><th>Team</th>@foreach ($g['columns'] as $label)<th>{{ $label }}</th>@endforeach</tr></thead>
                    <tbody>
                        @foreach ($g['rows'] as $i => $r)
                            <tr>
                                <td class="tn"><span class="rk">{{ $i + 1 }}</span>
                                    @include('frontend.sports.partials.logo', ['src' => $r['logo'], 'name' => $r['name'], 'short' => '', 'size' => 24])
                                    @if ($r['id'])<a href="{{ \App\Services\Sports\SportsRegistry::teamUrl($s, $r) }}" style="color:inherit">{{ $r['name'] }}</a>@else{{ $r['name'] }}@endif
                                </td>
                                @foreach (array_keys($g['columns']) as $key)<td>{{ $r['stats'][$key] ?? '-' }}</td>@endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    @endif
@endsection
