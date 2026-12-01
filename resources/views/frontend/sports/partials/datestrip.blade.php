{{-- ESPN style date picker. Vars: $league, optional $single (Carbon) --}}
@php
    $tzn = \App\Services\Sports\SportsRegistry::tz();
    $base = now($tzn)->startOfDay();
    $sel = isset($single) && $single ? $single->copy()->startOfDay() : null;
@endphp
<nav class="sx-dates" aria-label="Pick a date">
    <a href="{{ url('/sports/' . $league['slug']) }}" class="{{ $sel ? '' : 'on' }}"><b>Latest</b>&nbsp;</a>
    @for ($i = -3; $i <= 6; $i++)
        @php $d = $base->copy()->addDays($i); @endphp
        <a href="{{ url('/sports/' . $league['slug']) }}?date={{ $d->format('Y-m-d') }}" rel="nofollow" class="{{ $sel && $sel->isSameDay($d) ? 'on' : '' }}">{{ $i === 0 ? 'Today' : $d->format('D') }}<b>{{ $d->format('n/j') }}</b></a>
    @endfor
</nav>
