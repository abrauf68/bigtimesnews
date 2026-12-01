{{-- Team logo with a safe fallback badge (initials). Vars: $src, $name, $short (optional), $size (px, default 30) --}}
@php
    $nm = trim((string) ($name ?? ''));
    $sh = trim((string) ($short ?? ''));
    if ($sh !== '' && mb_strlen($sh) <= 4) {
        $ini = $sh;
    } else {
        $words = preg_split('/\s+/', preg_replace('/[^\p{L}\p{N}\s]/u', '', $nm), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $ini = count($words) > 1 ? implode('', array_map(fn ($w) => mb_substr($w, 0, 1), array_slice($words, 0, 3))) : mb_substr($nm, 0, 3);
    }
    $ini = mb_strtoupper($ini);
    $hue = crc32($nm) % 360;
    $px = (int) ($size ?? 30);
@endphp
<span class="sx-lg" style="--s:{{ $px }}px;--h:{{ $hue }}" aria-hidden="true">{{ $ini }}@if (!empty($src))<img src="{{ $src }}" alt="" width="{{ $px }}" height="{{ $px }}" loading="lazy" decoding="async" referrerpolicy="no-referrer" onload="this.parentNode.classList.add('ok')" onerror="this.remove()">@endif</span>
