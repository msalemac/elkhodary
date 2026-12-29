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
    $store = $site['store'] ?? null;   // STEP 21b: الموقع والتطبيق
    $mobileNav = (bool) ($store?->mobile_nav_enabled ?? true);
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="{{ ($store?->pwa_enabled ?? false) ? $store->pwa_theme_color : $look['secondary'] }}">
    @if (($store?->pwa_enabled ?? false) && Route::has('pwa.manifest'))
        <link rel="manifest" href="{{ route('pwa.manifest') }}">
        <link rel="apple-touch-icon" href="{{ route('pwa.icon', 192) }}">
        <meta name="apple-mobile-web-app-capable" content="yes">
        <meta name="apple-mobile-web-app-title" content="{{ $store->pwa_short_name ?: $site['name'] }}">
    @endif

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
            @php($gridS = rescue(fn () => app(\Modules\System\Settings\StoreSettings::class), null, false))
            --g-m: {{ max(1, min(2, (int) ($gridS->grid_mobile ?? 2))) }};   /* FIX-107: عدد الكروت في الصف — من الموقع والتطبيق */
            --g-t: {{ max(2, min(4, (int) ($gridS->grid_tablet ?? 3))) }};
            --g-d: {{ max(3, min(6, (int) ($gridS->grid_desktop ?? 4))) }};
            --g-df: {{ min(4, max(3, (int) ($gridS->grid_desktop ?? 4))) }};   /* جنب الفلاتر: 4 بالكتير عشان الكارت ما يبقاش ضيق */
            --g-df2: {{ min(4, max(3, (int) ($gridS->grid_desktop ?? 4))) - 1 }};
        }
        html { font-size: {{ $look['font_size'] ?? 16 }}px; }
    </style>

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    {{-- 🛞 واجهة المعرض (STEP 14): CSS وJS عاديين ← بيشتغلوا من غير assets:build --}}
    <link rel="stylesheet" href="{{ asset('css/store.css') }}?v={{ @filemtime(public_path('css/store.css')) }}">
    @include('site.partials.tracking-head')
    @stack('head')
</head>
<body class="store min-h-screen flex flex-col {{ $mobileNav ? 'has-mnav' : '' }} {{ ($gridS->header_tabs_mobile ?? true) ? '' : 'no-mtabs' }}"
      @if (($store?->pwa_enabled ?? false) && Route::has('pwa.sw')) data-sw="{{ route('pwa.sw') }}" data-install="{{ $store->pwa_install_prompt ? 1 : 0 }}" @endif>
    @include('site.partials.tracking-body')

    @if ($look['top_bar'])
        @include('site.partials.topbar')
    @endif

    @include('site.partials.header')

    @if ($store?->help_bar_enabled ?? true)
        @include('site.partials.help-bar', ['text' => $store?->help_bar_text])
    @endif

    @include('site.partials.ad', ['slot' => 'header'])   {{-- H-2 --}}

    <main id="main" class="flex-1">
        @include('site.fitment.widget', ['mode' => 'top', 'place' => trim($__env->yieldContent('fw_place'))])   {{-- FIX-69 --}}
        @if (\Modules\Catalog\Support\Fitment\Widget::toolsAlone(trim($__env->yieldContent('fw_place'))))
            <div class="wrap ftools-wrap">@include('site.fitment.tools-bar')</div>   {{-- FIX-70 --}}
        @endif
        @include('site.partials.cat-bar', ['place' => trim($__env->yieldContent('fw_place'))])   {{-- FIX-115 --}}
        @yield('content')
    </main>

    @include('site.partials.ad', ['slot' => 'footer'])   {{-- H-2 --}}
    @include('site.partials.footer')
    @include('site.fitment.widget', ['mode' => 'float'])   {{-- FIX-69 --}}

    @if ($site['contact']['whatsapp_float'])
        <a class="fab {{ ($site['contact']['whatsapp_side'] ?? 'start') === 'end' ? 'fab-end' : '' }}" href="{{ \Modules\System\Support\Site::whatsapp(t('store.fab.message', 'السلام عليكم، عندي استفسار من الموقع')) }}"
           target="_blank" rel="noopener" aria-label="{{ t('store.fab.label', 'تواصل على واتساب') }}"><x-site-icon name="whatsapp-logo" weight="fill" /></a>
    @endif

    @include('site.partials.ask-sheet')

    @if ($mobileNav)
        @include('site.partials.mobile-bar')
    @endif
    @includeWhen(($store?->pwa_enabled ?? false) && ($store?->pwa_install_prompt ?? false), 'site.partials.install-prompt')

    <script src="{{ asset('js/store.js') }}?v={{ @filemtime(public_path('js/store.js')) }}" defer></script>
    @stack('scripts')
</body>
</html>
