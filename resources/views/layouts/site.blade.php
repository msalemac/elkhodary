{{--
    هيكل الموقع العام. كل البيانات من $site (Modules\System\Support\Site — الإعدادات).
    الصفحة: @extends('layouts.site') + @section('title') / @section('description') / @section('content')
--}}
@php
    $look = $site['look'];
    // قيم الـ section بتيجي escaped — بنرجّعها عشان ما تتعملش escape مرتين تحت
    $pageTitle = html_entity_decode(trim($__env->yieldContent('title')), ENT_QUOTES);
    $title = $site['seo']?->title($pageTitle ?: null, $site['name']) ?? $site['name'];
    $description = html_entity_decode(trim($__env->yieldContent('description')), ENT_QUOTES)
        ?: ($site['seo']?->default_description ?: $site['description']);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ $look['secondary'] }}">

    {{-- الوضع الليلي قبل الرسم (من غير وميض) --}}
    <script>
        (function () {
            var mode = @json($look['theme_mode']), allow = @json($look['theme_toggle']), saved = null;
            try { if (allow) saved = localStorage.getItem('theme'); } catch (e) {}
            var dark = saved ? saved === 'dark'
                : (mode === 'dark' || (mode === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches));
            document.documentElement.classList.toggle('dark', dark);
        })();
    </script>

    @include('site.partials.seo-head', ['title' => $title, 'description' => $description])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="{{ $look['font_url'] }}">
    <style>
        :root {
            --brand-primary: {{ $look['primary'] }};
            --brand-secondary: {{ $look['secondary'] }};
            --site-font: '{{ $look['font_family'] }}';
            --site-r: {{ $look['radius'][0] ?? '.875rem' }};
            --site-rl: {{ $look['radius'][1] ?? '1.5rem' }};
            --site-shadow: {{ $look['shadow'][0] ?? 'none' }};
            --site-shadow-lg: {{ $look['shadow'][1] ?? 'none' }};
        }
        html { font-size: {{ $look['font_size'] ?? 16 }}px; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('site.partials.tracking-head')
    @stack('head')
</head>
<body class="min-h-screen flex flex-col pb-24 md:pb-0">
    @include('site.partials.tracking-body')

    @if ($look['top_bar'])
        @include('site.partials.topbar')
    @endif

    @include('site.partials.header')

    <main id="main" class="flex-1">
        @yield('content')
    </main>

    @include('site.partials.footer')
    @include('site.partials.mobile-bar')

    @if ($site['contact']['whatsapp_float'])
        @include('site.partials.whatsapp-float')
    @endif

    @stack('scripts')
</body>
</html>
