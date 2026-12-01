<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<meta name="csrf-token" content="{{ csrf_token() }}">
<meta name="title" content="@yield('meta_title')">
<meta name="description" content="@yield('meta_description')">
<meta name="keywords" content="@yield('meta_keywords')">
<meta name="author" content="@yield('author')">
<meta name="theme-color" content="#2757fd">
@if (request()->is('/'))
    <link rel="canonical" href="{{ url('/') }}" />
@else
    <link rel="canonical" href="{{ url()->current() }}" />
@endif
<meta name="robots" content="@yield('robots', 'index, follow')">
<link rel="sitemap" type="application/xml" href="{{ route('sitemap.index') }}" />
<link rel="alternate" type="application/rss+xml" title="{{ \App\Helpers\Helper::getCompanyName() }} RSS feed" href="{{ route('frontend.feed') }}" />

<!-- Open Graph Tags -->
<meta property="og:locale" content="en_US">
<meta property="og:type" content="@yield('og_type', 'website')">
<meta property="og:title" content="@yield('meta_title')" />
<meta property="og:description" content="@yield('meta_description')" />
@if (request()->is('/'))
    <meta property="og:url" content="{{ url('/') }}" />
@else
    <meta property="og:url" content="{{ url()->current() }}" />
@endif
<meta property="og:site_name" content="{{ \App\Helpers\Helper::getCompanyName() }}">
@hasSection('og_image')
    <meta property="og:image" content="@yield('og_image')">
@else
    <meta property="og:image" content="{{ url('assets/img/social-og.png') }}">
    <meta property="og:image:width" content="1200">
    <meta property="og:image:height" content="630">
@endif
<meta property="og:image:type" content="image/png">

<meta name="twitter:card" content="summary_large_image">
<meta name="twitter:title" content="@yield('meta_title')">
<meta name="twitter:description" content="@yield('meta_description')">
<meta name="twitter:image" content="@yield('og_image', url('assets/img/social-og.png'))">

<!-- Favicon -->
<link rel="icon" href="{{ url('favicons/favicon.ico') }}" />
<link rel="icon" type="image/png" href="{{ url('favicons/favicon-96x96.png') }}" sizes="96x96" />
<link rel="icon" type="image/svg+xml" href="{{ url('favicons/favicon.svg') }}" />
<link rel="shortcut icon" href="{{ url('favicons/favicon.ico') }}" />
<link rel="apple-touch-icon" sizes="180x180" href="{{ url('favicons/apple-touch-icon.png') }}" />
<link rel="manifest" href="{{ url('favicons/site.webmanifest') }}" />

<meta name="google-site-verification" content="hznWLkOHa7zqBqtIefDNI9wKxw2sA7d42vBJw97RnuM" />

<!-- Google tag (gtag.js) -->
<script async src="https://www.googletagmanager.com/gtag/js?id=G-WV06PG4LLK"></script>
<script>
  window.dataLayer = window.dataLayer || [];
  function gtag(){dataLayer.push(arguments);}
  gtag('js', new Date());

  gtag('config', 'G-WV06PG4LLK');
</script>


<!-- Pinterest -->
<meta name="p:domain_verify" content="5dd9e1d5be6c054a52322cb8e586836d"/>

<!-- Clarity tracking code for https://bigtimesnews.com -->
<script type="text/javascript">
    (function(c,l,a,r,i,t,y){
        c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};
        t=l.createElement(r);t.async=1;t.src="https://www.clarity.ms/tag/"+i;
        y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);
    })(window, document, "clarity", "script", "yuq5304dbz");
</script>

<!-- Structured data (JSON-LD) pushed in from individual pages -->
@stack('schema')
