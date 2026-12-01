@extends('frontend.layouts.master')

@section('author', config('site.name'))

@section('css')
<link rel="preconnect" href="https://a.espncdn.com" crossorigin>
<link rel="dns-prefetch" href="https://a.espncdn.com">
<style>
    .sx { --sx-ink:#0b1220; --sx-text:#334155; --sx-muted:#64748b; --sx-line:#e2e8f0; --sx-soft:#f1f5f9; --sx-card:#fff; --sx-accent:#2757fd; --sx-live:#e11d48; --sx-win:#0b1220; --sx-hero1:#0b1220; --sx-hero2:#1e293b; font-size: 15px; }
    html.uc-dark .sx { --sx-ink:#f8fafc; --sx-text:#cbd5e1; --sx-muted:#94a3b8; --sx-line:#273244; --sx-soft:#162033; --sx-card:#0f172a; --sx-accent:#7aa2ff; --sx-live:#fb7185; --sx-win:#fff; --sx-hero1:#111a2e; --sx-hero2:#1c2a46; }
    .sx a { text-decoration: none; }
    .sx .sx-wrap { max-width: 1120px; margin: 0 auto; color: var(--sx-text); }

    /* ESPN-style dark league nav */
    .sx .sx-bar { display: flex; gap: 0; overflow-x: auto; background: #111; border-radius: 8px; padding: 0 .4rem; margin-bottom: .6rem; scrollbar-width: none; -webkit-overflow-scrolling: touch; }
    .sx .sx-bar::-webkit-scrollbar { display: none; }
    .sx .sx-bar a { flex: none; padding: .85rem .9rem .8rem; color: #d4d4d8; font-weight: 700; font-size: .78rem; letter-spacing: .05em; text-transform: uppercase; border-bottom: 3px solid transparent; white-space: nowrap; }
    .sx .sx-bar a:hover { color: #fff; }
    .sx .sx-bar a.on { color: #fff; border-bottom-color: #d00; }
    .sx .sx-bar a.live::before { content: ''; display: inline-block; width: 7px; height: 7px; margin-right: .4rem; border-radius: 50%; background: #ff3b30; animation: sxp 1.4s infinite; }
    @keyframes sxp { 50% { opacity: .25; } }
    .sx .sx-lg { position: relative; flex: none; display: inline-grid; place-items: center; width: var(--s,30px); height: var(--s,30px); border-radius: 50%; background: hsl(var(--h,210) 38% 42%); color: #fff; font-weight: 800; font-size: calc(var(--s,30px) * .32); letter-spacing: -.02em; line-height: 1; overflow: hidden; vertical-align: middle; }
    .sx .sx-lg img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: contain; }
    .sx .sx-lg.ok { background: transparent; color: transparent; overflow: visible; }

    .sx .sx-crumb { font-size: .8rem; color: var(--sx-muted); margin: .25rem 0 .6rem; }
    .sx .sx-crumb a { color: var(--sx-muted); } .sx .sx-crumb a:hover { color: var(--sx-accent); }
    .sx h1 { color: var(--sx-ink); font-size: clamp(1.5rem, 3.4vw, 2.05rem); line-height: 1.15; font-weight: 800; letter-spacing: -.01em; margin: 0 0 .35rem; }
    .sx h2 { color: var(--sx-ink); font-size: 1.05rem; font-weight: 800; margin: 0; }
    .sx .sx-sub { color: var(--sx-muted); font-size: .95rem; line-height: 1.55; margin: 0 0 1rem; max-width: 70ch; }

    /* section header */
    .sx .sx-sec { display: flex; align-items: center; justify-content: space-between; gap: 1rem; margin: 1.5rem 0 .75rem; padding: 0 0 .45rem; border-bottom: 1px solid var(--sx-line); }
    .sx .sx-sec h2 { font-size: 1.15rem; font-weight: 800; letter-spacing: -.005em; }
    .sx .sx-sec h2 a { color: inherit; } .sx .sx-sec h2 a:hover { color: var(--sx-live); }
    .sx .sx-sec .more { font-size: .78rem; font-weight: 700; color: var(--sx-muted); text-transform: uppercase; letter-spacing: .04em; } .sx .sx-sec .more:hover { color: var(--sx-live); }
    .sx .sx-sec .tag { font-size: .62rem; font-weight: 800; padding: .12rem .4rem; border-radius: 3px; color: #fff; background: #d00; text-transform: uppercase; letter-spacing: .06em; margin-left: .55rem; vertical-align: middle; }

    /* date strip */
    .sx .sx-dates { display: flex; gap: .35rem; overflow-x: auto; padding-bottom: .5rem; margin: .25rem 0 .25rem; border-bottom: 1px solid var(--sx-line); scrollbar-width: none; }
    .sx .sx-dates::-webkit-scrollbar { display: none; }
    .sx .sx-dates a { flex: none; min-width: 62px; text-align: center; padding: .4rem .5rem .45rem; border-bottom: 3px solid transparent; font-size: .7rem; font-weight: 700; text-transform: uppercase; letter-spacing: .04em; color: var(--sx-muted); line-height: 1.3; }
    .sx .sx-dates a b { display: block; font-size: .95rem; letter-spacing: 0; color: var(--sx-ink); }
    .sx .sx-dates a:hover { color: var(--sx-ink); } .sx .sx-dates a.on { border-bottom-color: #d00; color: var(--sx-ink); }

    /* sub tabs */
    .sx .sx-tabs { display: flex; gap: 1.4rem; overflow-x: auto; border-bottom: 1px solid var(--sx-line); margin: 1rem 0 1.1rem; scrollbar-width: none; }
    .sx .sx-tabs::-webkit-scrollbar { display: none; }
    .sx .sx-tabs a { flex: none; padding: .65rem 0; color: var(--sx-muted); font-weight: 700; font-size: .9rem; border-bottom: 3px solid transparent; margin-bottom: -1px; white-space: nowrap; }
    .sx .sx-tabs a:hover { color: var(--sx-ink); }
    .sx .sx-tabs a.on { color: var(--sx-ink); border-bottom-color: #d00; }

    /* scoreboard cards (ESPN style: flat, no side stripe) */
    .sx .sx-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: .75rem; }
    .sx .sx-card { position: relative; background: var(--sx-card); border: 1px solid var(--sx-line); border-radius: 8px; padding: .6rem .9rem .5rem; transition: box-shadow .15s, border-color .15s; }
    .sx .sx-card:hover { border-color: #b8bfca; box-shadow: 0 2px 10px rgba(15,23,42,.08); }
    .sx .sx-cover { position: absolute; inset: 0; z-index: 1; border-radius: 8px; }
    .sx .sx-st { display: flex; justify-content: space-between; gap: .6rem; font-size: .68rem; font-weight: 700; letter-spacing: .05em; text-transform: uppercase; color: var(--sx-muted); margin-bottom: .3rem; }
    .sx .sx-st .lv { color: var(--sx-live); display: inline-flex; align-items: center; gap: .35rem; }
    .sx .sx-st .lv .dot { width: 6px; height: 6px; border-radius: 50%; background: var(--sx-live); animation: sxp 1.4s infinite; }
    .sx .sx-st .lg { max-width: 55%; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sx .sx-tm { display: flex; align-items: center; gap: .7rem; padding: .3rem 0; }
    .sx .sx-tm .nm { flex: 1; min-width: 0; font-weight: 700; font-size: .95rem; color: var(--sx-ink); overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .sx .sx-tm .nm small { display: block; font-weight: 500; font-size: .7rem; color: var(--sx-muted); }
    .sx .sx-tm .sc { font-weight: 800; font-size: 1.35rem; color: var(--sx-ink); font-variant-numeric: tabular-nums; }
    .sx .sx-tm.ck .sc { font-size: 1rem; text-align: right; }
    .sx .sx-tm.ck .sc small { display: block; font-weight: 500; font-size: .7rem; color: var(--sx-muted); }
    .sx .sx-tm.lose .nm, .sx .sx-tm.lose .sc { color: var(--sx-muted); font-weight: 600; }
    .sx .sx-res { font-size: .78rem; font-weight: 700; color: var(--sx-ink); margin-top: .35rem; }
    .sx .sx-ft { display: flex; gap: 1rem; align-items: center; margin-top: .4rem; padding-top: .45rem; border-top: 1px solid var(--sx-line); font-size: .68rem; text-transform: uppercase; letter-spacing: .04em; position: relative; z-index: 2; color: var(--sx-muted); }
    .sx .sx-ft a { color: var(--sx-ink); font-weight: 800; } .sx .sx-ft a:hover { color: var(--sx-live); }
    .sx .sx-ft .tv { margin-left: auto; font-weight: 600; text-transform: none; letter-spacing: 0; color: var(--sx-muted); }

    /* match banner */
    .sx .sx-hero { background: linear-gradient(135deg, var(--sx-hero1), var(--sx-hero2)); color: #fff; border-radius: 10px; border-bottom: 3px solid #d00; padding: 1.1rem 1.25rem 1rem; margin: .5rem 0 0; }
    .sx .sx-hero .top { display: flex; justify-content: space-between; gap: 1rem; font-size: .76rem; font-weight: 700; letter-spacing: .04em; text-transform: uppercase; color: #cbd5e1; }
    .sx .sx-hero .top a { color: #cbd5e1; } .sx .sx-hero .top a:hover { color: #fff; }
    .sx .sx-hero .row { display: grid; grid-template-columns: 1fr auto 1fr; align-items: center; gap: 1rem; padding: 1rem 0 .4rem; }
    .sx .sx-hero .side { display: flex; align-items: center; gap: .9rem; min-width: 0; }
    .sx .sx-hero .side.r { flex-direction: row-reverse; text-align: right; }
        .sx .sx-hero .side b { display: block; font-size: 1.08rem; line-height: 1.2; }
    .sx .sx-hero .side small { color: #cbd5e1; font-size: .78rem; }
    .sx .sx-hero .mid { text-align: center; }
    .sx .sx-hero .big { font-size: clamp(1.7rem, 5.5vw, 3rem); font-weight: 800; font-variant-numeric: tabular-nums; white-space: nowrap; }
    .sx .sx-hero .big i { opacity: .35; font-style: normal; padding: 0 .35rem; }
    .sx .sx-hero .stt { display: inline-block; margin-top: .2rem; font-size: .78rem; font-weight: 800; letter-spacing: .05em; text-transform: uppercase; padding: .22rem .65rem; border-radius: 999px; background: rgba(255,255,255,.14); }
    .sx .sx-hero .stt.live { background: var(--sx-live); }
    .sx .sx-hero .ckscore { font-size: 1.15rem; font-weight: 800; margin-top: .15rem; font-variant-numeric: tabular-nums; }
    .sx .sx-hero .ckscore small { font-size: .74rem; font-weight: 500; color: #cbd5e1; display: block; }
    .sx .sx-hero .res { text-align: center; font-weight: 700; padding: .2rem 0 .1rem; color: #fde68a; }
    .sx .sx-hero .meta { text-align: center; font-size: .8rem; color: #cbd5e1; padding-top: .35rem; }
    .sx .sx-hero table { width: 100%; font-size: .82rem; margin-top: .8rem; border-collapse: collapse; }
    .sx .sx-hero th, .sx .sx-hero td { padding: .3rem .5rem; text-align: center; color: #e2e8f0; }
    .sx .sx-hero th:first-child, .sx .sx-hero td:first-child { text-align: left; } .sx .sx-hero th { font-size: .68rem; color: #94a3b8; font-weight: 700; }
    .sx .sx-hero td:last-child, .sx .sx-hero th:last-child { font-weight: 800; color: #fff; }

    /* tables */
    .sx .sx-tw { overflow-x: auto; border: 1px solid var(--sx-line); border-radius: 8px; margin: .6rem 0 1.2rem; -webkit-overflow-scrolling: touch; background: var(--sx-card); }
    .sx table.sx-t { width: 100%; border-collapse: separate; border-spacing: 0; font-size: .86rem; font-variant-numeric: tabular-nums; }
    .sx table.sx-t th { background: var(--sx-soft); color: var(--sx-muted); text-align: right; font-size: .68rem; font-weight: 800; text-transform: uppercase; letter-spacing: .05em; padding: .6rem .75rem; white-space: nowrap; border-bottom: 1px solid var(--sx-line); }
    .sx table.sx-t td { text-align: right; padding: .6rem .75rem; border-bottom: 1px solid var(--sx-line); color: var(--sx-text); white-space: nowrap; background: var(--sx-card); }
    .sx table.sx-t th:first-child, .sx table.sx-t td:first-child { text-align: left; position: sticky; left: 0; z-index: 1; }
    .sx table.sx-t th:first-child { background: var(--sx-soft); }
    .sx table.sx-t tbody tr:hover td { background: var(--sx-soft); }
    .sx table.sx-t tr:last-child td { border-bottom: 0; }
    .sx table.sx-t td.tn { font-weight: 700; color: var(--sx-ink); }
    .sx table.sx-t td.tn .sx-lg { margin-right: .55rem; }
    .sx table.sx-t td.tn .rk { display: inline-block; min-width: 1.5rem; color: var(--sx-muted); font-weight: 700; }
    .sx table.sx-t td.dim { color: var(--sx-muted); text-align: left; white-space: normal; min-width: 160px; font-size: .8rem; }
    .sx table.sx-t td.strong { font-weight: 800; color: var(--sx-ink); }
    .sx .sx-cap { font-weight: 800; color: var(--sx-ink); font-size: .95rem; margin: 1.3rem 0 .2rem; display: flex; align-items: center; gap: .55rem; }
        .sx .sx-cap small { color: var(--sx-muted); font-weight: 600; margin-left: auto; font-size: .8rem; }

    /* feeds */
    .sx .sx-feed { list-style: none; margin: 0; padding: 0; border-left: 2px solid var(--sx-line); margin-left: .6rem; }
    .sx .sx-feed li { position: relative; padding: .55rem 0 .55rem 1.1rem; display: grid; grid-template-columns: 66px 1fr; gap: .8rem; line-height: 1.5; font-size: .93rem; }
    .sx .sx-feed li::before { content: ''; position: absolute; left: -6px; top: 1.05rem; width: 10px; height: 10px; border-radius: 50%; background: var(--sx-card); border: 2px solid var(--sx-line); }
    .sx .sx-feed li.sc::before { border-color: var(--sx-live); background: var(--sx-live); }
    .sx .sx-feed li.sc .tx { font-weight: 700; color: var(--sx-ink); }
    .sx .sx-feed .tmx { font-weight: 800; font-size: .76rem; color: var(--sx-muted); padding-top: .1rem; }
    .sx .sx-panel { background: var(--sx-card); border: 1px solid var(--sx-line); border-radius: 8px; padding: 1rem 1.1rem; }
    .sx .sx-cols { display: grid; grid-template-columns: 1fr 1fr; gap: 1.1rem; }
    .sx .sx-kv { display: grid; grid-template-columns: max-content 1fr; gap: .45rem 1.1rem; font-size: .9rem; margin: .6rem 0 0; }
    .sx .sx-kv dt { color: var(--sx-muted); font-weight: 600; } .sx .sx-kv dd { margin: 0; color: var(--sx-ink); font-weight: 600; }
    .sx .sx-pending .sx-empty { display: none; }
    .sx .sx-skel { display: grid; grid-template-columns: repeat(auto-fill, minmax(290px, 1fr)); gap: .75rem; margin-top: 1rem; }
    .sx .sx-skel i { height: 118px; border-radius: 8px; background: linear-gradient(90deg, var(--sx-soft) 25%, var(--sx-line) 37%, var(--sx-soft) 63%); background-size: 400% 100%; animation: sxs 1.3s ease infinite; }
    @keyframes sxs { 0% { background-position: 100% 50%; } 100% { background-position: 0 50%; } }
    .sx .sx-empty { padding: 1.6rem 1rem; border: 1px dashed var(--sx-line); border-radius: 12px; color: var(--sx-muted); text-align: center; }
    .sx .sx-note { font-size: .76rem; color: var(--sx-muted); margin-top: 1.6rem; }
    .sx .sx-seo { margin-top: 2rem; padding-top: 1.2rem; border-top: 1px solid var(--sx-line); font-size: .92rem; line-height: 1.7; color: var(--sx-text); }
    .sx .sx-seo h2 { margin-bottom: .4rem; }
    @media (max-width: 720px) {
        .sx .sx-cols { grid-template-columns: 1fr; }
        .sx .sx-hero .row { grid-template-columns: 1fr auto 1fr; gap: .4rem; }
        .sx .sx-hero .side { flex-direction: column; text-align: center; gap: .4rem; } .sx .sx-hero .side.r { flex-direction: column; text-align: center; }
        .sx .sx-hero .side b { font-size: .9rem; }
        .sx .sx-feed li { grid-template-columns: 52px 1fr; gap: .5rem; }
    }
</style>
@yield('page_css')
@endsection

@section('content')
@php
    $SR = \App\Services\Sports\SportsRegistry::class;
    $chipActive = trim($__env->yieldContent('active'));
@endphp
<div class="sx panel py-4 lg:py-6">
    <div class="container max-w-xl">
        <div class="sx-wrap">
            <nav class="sx-bar" aria-label="Sports navigation">
                <a href="{{ url('/sports') }}" class="{{ $chipActive === 'hub' ? 'on' : '' }}">All Sports</a>
                <a href="{{ url('/sports/live') }}" class="live {{ $chipActive === 'live' ? 'on' : '' }}">Live</a>
                @foreach ($SR::leagues() as $slug => $lg)
                    <a href="{{ url('/sports/' . $slug) }}" class="{{ $chipActive === $slug ? 'on' : '' }}">{{ $lg['name'] }}</a>
                @endforeach
                <a href="{{ url('/sports/cricket') }}" class="{{ $chipActive === 'cricket' ? 'on' : '' }}">Cricket</a>
            </nav>
            @if (auth()->check() && auth()->user()->can('view setting') && ($espnFails = \App\Services\Sports\EspnClient::failures()))
                <div style="background:#fef2f2;border:1px solid #fecaca;color:#991b1b;padding:.6rem .8rem;border-radius:8px;font-size:.8rem;margin-bottom:.6rem"><b>Admin only - ESPN request failed:</b><br>{!! implode('<br>', array_map('e', array_slice(array_unique($espnFails), 0, 6))) !!}</div>
            @endif
            <nav class="sx-crumb" aria-label="Breadcrumb">@yield('breadcrumb')</nav>
            <div id="sx-live" class="{{ !empty($sxPending) ? 'sx-pending' : '' }}" @if (!empty($sxPending)) data-fill="0" @elseif (!empty($sxStale)) data-fill="2500" @endif>
                @yield('page_body')
                @if (!empty($sxPending))<div class="sx-skel" aria-hidden="true"><i></i><i></i><i></i><i></i><i></i><i></i></div>@endif
            </div>
            <p class="sx-note">Scores and statistics update automatically and may be delayed by a few seconds. All times are Eastern Time (ET).</p>
        </div>
    </div>
</div>
@endsection

@section('script')
@if (trim($__env->yieldContent('is_live')) === '1' || !empty($sxPending) || !empty($sxStale))
<script>
    // The page itself is served instantly from cache. Fresh data is pulled in right after load, then every 30s while live.
    (function () {
        var box = document.getElementById('sx-live');
        if (!box || !window.fetch || !window.DOMParser) { return; }
        function pull() {
            return fetch(location.href, { headers: { 'X-Sx-Fill': '1', 'X-Requested-With': 'sx' }, credentials: 'same-origin', cache: 'no-store' })
                .then(function (r) { return r.ok ? r.text() : null; })
                .then(function (html) {
                    if (!html) { return; }
                    var fresh = new DOMParser().parseFromString(html, 'text/html').getElementById('sx-live');
                    if (fresh) { box.innerHTML = fresh.innerHTML; box.className = fresh.className; box.removeAttribute('data-fill'); }
                }).catch(function () {});
        }
        var d = box.getAttribute('data-fill');
        if (d !== null) { setTimeout(pull, parseInt(d, 10) || 0); }
        @if (trim($__env->yieldContent('is_live')) === '1')
        setInterval(function () { if (!document.hidden) { pull(); } }, 30000);
        @endif
    })();
</script>
@endif
@endsection
