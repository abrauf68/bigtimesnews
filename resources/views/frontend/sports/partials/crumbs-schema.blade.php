@php
    $items = [['name' => 'Home', 'item' => route('frontend.home')]];
    foreach ($crumbs as $c) { $items[] = $c; }
    $list = [];
    foreach ($items as $i => $c) { $list[] = ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'item' => $c['item']]; }
@endphp
<script type="application/ld+json">{!! json_encode(['@context' => 'https://schema.org', '@type' => 'BreadcrumbList', 'itemListElement' => $list], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
