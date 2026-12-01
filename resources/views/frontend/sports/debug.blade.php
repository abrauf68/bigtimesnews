<!doctype html>
<html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex"><title>Sports diagnostics</title>
<style>body{font:14px/1.5 system-ui,sans-serif;margin:24px;color:#111}table{border-collapse:collapse;margin:12px 0 28px}td,th{border:1px solid #ddd;padding:6px 10px;text-align:left}th{background:#f3f4f6}.ok{color:#15803d;font-weight:700}.bad{color:#b91c1c;font-weight:700}code,pre{background:#f3f4f6;padding:2px 5px;border-radius:4px;font-size:12px}pre{padding:12px;overflow:auto;max-height:480px}</style></head><body>
<h1>Sports diagnostics</h1>
<p>Each row below is a live call from <b>this server</b> to ESPN. If status is not 200, the pages show "temporarily unavailable".</p>

<h2>Leagues</h2>
<table><tr><th>League</th><th>Scoreboard HTTP</th><th>ms</th><th>KB</th><th>Events raw / parsed</th><th>Standings HTTP</th><th>Standings groups</th></tr>
@foreach ($rows as $r)
<tr><td>{{ $r['slug'] }}</td>
<td class="{{ $r['status'] === 200 ? 'ok' : 'bad' }}">{{ $r['status'] ?: 'FAIL' }}{{ $r['err'] ? ' ' . \Illuminate\Support\Str::limit($r['err'], 60) : '' }}</td>
<td>{{ $r['ms'] }}</td><td>{{ round($r['bytes'] / 1024) }}</td>
<td class="{{ $r['raw'] === $r['parsed'] ? 'ok' : 'bad' }}">{{ $r['raw'] }} / {{ $r['parsed'] }}</td>
<td class="{{ $r['st_status'] === 200 ? 'ok' : 'bad' }}">{{ $r['st_status'] ?: 'FAIL' }}</td><td>{{ $r['st_groups'] }}</td></tr>
@endforeach
</table>

<h2>Cricket series (ESPN header)</h2>
<p>HTTP <b class="{{ $cst === 200 ? 'ok' : 'bad' }}">{{ $cst ?: 'FAIL' }}</b> · {{ $cms }} ms · {{ round($cbytes / 1024) }} KB {{ $cerr }} · {{ count($series) }} series found</p>
<table><tr><th>Series id</th><th>Name</th><th>Tournament</th><th>Events</th><th>Page</th></tr>
@foreach ($series as $s)
<tr><td>{{ $s['id'] }}</td><td>{{ $s['name'] }}</td><td>{{ $s['tournament'] ? 'yes' : 'no' }}</td><td>{{ count($s['events']) }}</td><td><a href="{{ url('/sports/cricket-' . $s['id']) }}">/sports/cricket-{{ $s['id'] }}</a></td></tr>
@endforeach
</table>

<h2>Inspect a match payload</h2>
<form method="get"><input name="league" placeholder="league slug e.g. nba or cricket-8048" size="34" value="{{ request('league') }}"> <input name="event" placeholder="event id" value="{{ request('event') }}"> <button>Show JSON outline</button></form>
@if ($outline)<pre>{{ implode("\n", $outline) }}</pre>@endif
</body></html>
