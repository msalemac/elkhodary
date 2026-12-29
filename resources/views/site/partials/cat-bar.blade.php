{{-- FIX-115: شريط أيقونات الأقسام (الموقع والتطبيق ← شريط أيقونات الأقسام) --}}
@php($catBar = \Modules\System\Support\CatBar::items($place ?? null))
@if ($catBar)
    <div class="wrap">
        <nav class="shop-cats cat-bar" aria-label="{{ t('store.catbar', 'الأقسام') }}">
            @foreach ($catBar as $c)
                <a href="{{ $c['url'] }}" class="{{ $c['on'] ? 'on' : '' }}" @if ($c['on']) aria-current="page" @endif>
                    <span class="sc-i">@if ($c['image'])<img src="{{ $c['image'] }}" alt="" loading="lazy">@else<x-site-icon :name="$c['icon']" />@endif</span><b>{{ $c['name'] }}</b></a>
            @endforeach
        </nav>
    </div>
@endif
