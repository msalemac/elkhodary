{{-- FIX-70: شريط أدوات المقاسات — في صفحات الأدوات ($current) وفي الأماكن المختارة من اللوحة --}}
@php
    $ftTools = \Modules\Catalog\Support\Fitment\Widget::tools();
    $ftS = \Modules\Catalog\Support\Fitment\Widget::settings();
    $ftIc = ['sm' => 22, 'md' => 30, 'lg' => 40][$ftS?->tools_icon] ?? 30;
    $ftNew = $ftS?->tools_new_tab && empty($current);   // التنقل بين الأدوات نفسها يفضل في نفس التاب
@endphp
@if ($ftTools)
    <nav class="ftools" style="--ft-ic:{{ $ftIc }}px" aria-label="{{ t('fit.tools', 'أدوات المقاسات') }}">
        @foreach ($ftTools as $k => $x)
            <a href="{{ route($x['route']) }}" class="ft-card {{ ($current ?? null) === $k ? 'on' : '' }}" style="--tc:{{ \Modules\System\Support\Brand::forWhiteText($x['color']) }}"
               @if (($current ?? null) === $k) aria-current="page" @endif @if ($ftNew) target="_blank" rel="noopener" @endif>
                <span class="ft-i"><x-site-icon :name="$x['icon']" weight="duotone" /></span>
                <span class="ft-t"><b>{{ t(...$x['label']) }}</b><small>{{ t(...$x['sub']) }}</small></span>
            </a>
        @endforeach
    </nav>
@endif
