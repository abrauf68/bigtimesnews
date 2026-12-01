@php $act = $act ?? 'scores'; $s = $league['slug']; $ck = $league['sport'] === 'cricket'; @endphp
<nav class="sx-tabs" aria-label="{{ $league['name'] }} sections">
    <a href="{{ url("/sports/$s") }}" class="{{ $act === 'scores' ? 'on' : '' }}">{{ $ck ? 'Matches' : 'Scores' }}</a>
    @if ($league['standings'] ?? false)<a href="{{ url("/sports/$s/standings") }}" class="{{ $act === 'standings' ? 'on' : '' }}">{{ $ck ? 'Points Table' : 'Standings' }}</a>@endif
    <a href="{{ url("/sports/$s/schedule") }}" class="{{ $act === 'schedule' ? 'on' : '' }}">Schedule</a>
    <a href="{{ url("/sports/$s/teams") }}" class="{{ $act === 'teams' ? 'on' : '' }}">{{ $ck ? 'Squads' : 'Teams' }}</a>
</nav>
