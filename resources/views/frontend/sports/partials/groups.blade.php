{{-- Live / Upcoming / Finished blocks for one league. Vars: $groups, $league --}}
@foreach ([['live', 'Live now', true], ['upcoming', 'Upcoming', false], ['final', $league['sport'] === 'cricket' ? 'Recent results' : 'Final scores', false]] as [$key, $label, $isLive])
    @if (!empty($groups[$key]))
        <div class="sx-sec"><h2>{{ $label }}@if ($isLive)<span class="tag">Live</span>@endif</h2></div>
        <div class="sx-grid">@foreach ($groups[$key] as $e)@include('frontend.sports.partials.event', ['e' => $e, 'ls' => $league['slug']])@endforeach</div>
    @endif
@endforeach
