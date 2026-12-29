{{-- FIX-115/117: شريط أيقونات الأقسام بشكل شريط الأدوات (الموقع والتطبيق ← شريط أيقونات الأقسام) --}}
@php($catBar = \Modules\System\Support\CatBar::items($place ?? null))
@if ($catBar)
    <div class="wrap">
        <nav class="ftools cat-bar" aria-label="{{ t('store.catbar', 'الأقسام') }}">
            @foreach ($catBar as $c)
                <a href="{{ $c['url'] }}" class="ft-card {{ $c['on'] ? 'on' : '' }}" style="--tc:{{ \Modules\System\Support\Brand::forWhiteText($c['color']) }}" @if ($c['on']) aria-current="page" @endif>
                    <span class="ft-i">@if ($c['image'])<img src="{{ $c['image'] }}" alt="" loading="lazy">@else<x-site-icon :name="$c['icon']" weight="duotone" />@endif</span>
                    <span class="ft-t"><b>{{ $c['name'] }}</b>@if ($c['text'])<small>{{ \Illuminate\Support\Str::limit(strip_tags($c['text']), 40) }}</small>@endif</span>
                </a>
            @endforeach
        </nav>
    </div>
@endif
