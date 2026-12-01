@php
    $SR = \App\Services\Sports\SportsRegistry::class;
    $ls = $ls ?? ($league['slug'] ?? '');
    $home = $e['home']; $away = $e['away'];
    $ck = ($league['sport'] ?? '') === 'cricket';
    $terms = $SR::terms($league);
    $live = $e['state'] === 'in';
    $when = $e['date'] ? $e['date']->format('D, M j · g:i A') . ' ' . config('sports.timezone_label', 'ET') : '';
    $anyWinner = $away['winner'] || $home['winner'];
@endphp
<div class="sx-card {{ $live ? 'is-live' : '' }}">
    <a class="sx-cover" href="{{ $SR::matchUrl($ls, $e) }}" aria-label="{{ $e['name'] }}"></a>
    <div class="sx-st">
        @if ($live)<span class="lv"><i class="dot"></i>{{ (strtolower((string) $e['detail']) === 'live' || !$e['detail']) ? 'Live' : $e['detail'] }}</span>
        @elseif ($e['state'] === 'post')<span>{{ $ck ? 'Result' : ($e['detail'] ?: 'Final') }}</span>
        @else<span>{{ $when }}</span>@endif
        @if (!empty($showLeague))<span class="lg">{{ $league['name'] }}</span>@endif
    </div>
    @foreach ([$away, $home] as $t)
        @php
            $lose = $e['state'] === 'post' && $anyWinner && !$t['winner'];
            $main = $t['score']; $rest = '';
            if ($ck && preg_match('/^([^(]+?)\s*(\(.*)$/', (string) $t['score'], $mm)) { $main = trim($mm[1]); $rest = $mm[2]; }
        @endphp
        <div class="sx-tm {{ $ck ? 'ck' : '' }} {{ $lose ? 'lose' : '' }}">
            @include('frontend.sports.partials.logo', ['src' => $t['logo'], 'name' => $t['name'], 'short' => $t['short'], 'size' => 32])
            <span class="nm">{{ $t['name'] }}@if ($t['record'] || ($t['rank'] ?? null))<small>{{ ($t['rank'] ?? null) ? '#' . $t['rank'] . ' ' : '' }}{{ $t['record'] }}</small>@endif</span>
            @if ($e['state'] !== 'pre' && $t['score'] !== '')<span class="sc">{{ $main }}@if ($rest)<small>{{ $rest }}</small>@endif</span>@endif
        </div>
    @endforeach
    @if ($ck && $e['state'] !== 'pre' && $e['summary'] && !in_array(strtolower($e['summary']), ['final', 'live', 'in progress'], true))
        <div class="sx-res">{{ $e['summary'] }}</div>
    @endif
    <div class="sx-ft">
        @if ($e['state'] === 'pre')
            <a href="{{ $SR::matchUrl($ls, $e) }}">Preview</a>
        @else
            <a href="{{ $SR::matchUrl($ls, $e, 'scorecard') }}">{{ $terms['scorecard'] }}</a>
            <a href="{{ $SR::matchUrl($ls, $e, 'commentary') }}">{{ $terms['commentary'] }}</a>
        @endif
        @if ($e['broadcast'])<span class="tv">{{ implode(', ', array_slice($e['broadcast'], 0, 2)) }}</span>@elseif ($e['venue'])<span class="tv" style="overflow:hidden;text-overflow:ellipsis;white-space:nowrap;max-width:50%">{{ $e['venue'] }}</span>@endif
    </div>
</div>
