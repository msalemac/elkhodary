{{-- السيو: العنوان والوصف والمشاركة والتحقق — من الإعدادات ← السيو والتتبع --}}
<title>{{ $title }}</title>
@if ($description)
    <meta name="description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 300) }}">
@endif
<link rel="canonical" href="{{ url()->current() }}">
@unless ($site['indexable'])
    <meta name="robots" content="noindex, nofollow">
@endunless

<meta property="og:type" content="website">
<meta property="og:locale" content="ar_EG">
<meta property="og:site_name" content="{{ $site['name'] }}">
<meta property="og:title" content="{{ $title }}">
@if ($description)<meta property="og:description" content="{{ \Illuminate\Support\Str::limit(strip_tags($description), 300) }}">@endif
<meta property="og:url" content="{{ url()->current() }}">
@if ($site['og_image'])
    <meta property="og:image" content="{{ $site['og_image'] }}">
    <meta name="twitter:card" content="summary_large_image">
@endif

@if ($site['seo']?->google_verification)
    <meta name="google-site-verification" content="{{ $site['seo']->google_verification }}">
@endif
@if ($site['seo']?->bing_verification)
    <meta name="msvalidate.01" content="{{ $site['seo']->bing_verification }}">
@endif

@if ($site['favicon'])
    <link rel="icon" href="{{ $site['favicon'] }}">
    <link rel="apple-touch-icon" href="{{ $site['favicon'] }}">
@endif
