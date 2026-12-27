{{-- 🛞 الهيدر (النموذج المعتمد): اللوجو · التابات (المظهر ← القوائم ← الهيدر) · مفتوح/مغلق · البحث · الوضع الليلي --}}
@php
    $openNow = $site['contact']['hours']['open_now'];
    $current = url()->current();
@endphp
<header class="s-header">
    <div class="wrap bar">
        <a class="logo" href="{{ route('home') }}" aria-label="{{ $site['name'] }}">
            @if ($site['logo_dark'] ?: $site['logo'])
                <img src="{{ $site['logo_dark'] ?: $site['logo'] }}" @imgsize($site['logo_dark'] ?: $site['logo']) alt="{{ $site['name'] }}">
            @else
                {{ $site['name'] }}
            @endif
        </a>

        @if (! empty($menus['header']))
            <nav class="tabs" aria-label="{{ t('nav.main', 'القائمة الرئيسية') }}">
                @foreach ($menus['header'] as $link)
                    <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif
                       class="{{ rtrim($link['url'], '/') === rtrim($current, '/') || ($link['url'] !== url('/') && str_starts_with($current, rtrim($link['url'], '/') . '/')) ? 'on' : '' }}">
                        @if ($link['icon'])<x-site-icon :name="$link['icon']" />@endif{{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
        @endif

        <div class="hicons">
            @if ($openNow !== null)
                <span class="open {{ $openNow ? '' : 'closed' }}">{{ $openNow ? t('store.open_now', 'مفتوح الآن') : t('store.closed_now', 'مغلق الآن') }}</span>
            @endif
            @if (Route::has('store.search'))
                <a class="hbtn" href="{{ route('store.search') }}" aria-label="{{ t('header.search', 'بحث') }}"><x-site-icon name="magnifying-glass" /></a>
            @endif
            @if ($site['look']['theme_toggle'])
                <button type="button" class="hbtn" data-theme-toggle aria-label="{{ t('header.theme_toggle', 'تبديل الوضع الليلي') }}"><x-site-icon name="moon" /></button>
            @endif
        </div>
    </div>
</header>
