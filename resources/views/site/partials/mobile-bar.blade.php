{{-- شريط الموبايل السفلي: أهم 4 أفعال (اللي مالوش بيانات بيختفي) --}}
@php
    $c = $site['contact'];
    $items = [['url' => route('home'), 'icon' => 'heroicon-o-home', 'label' => t('mobile.home', 'الرئيسية'), 'svg' => false]];
    if ($c['phones']) {
        $items[] = ['url' => 'tel:' . preg_replace('/[^\d+]/', '', $c['phones'][0]['number']), 'icon' => 'heroicon-o-phone', 'label' => t('mobile.call', 'اتصل'), 'svg' => false];
    }
    if ($c['whatsapp']) {
        $items[] = ['url' => $c['whatsapp'][0]['link'], 'icon' => 'si-whatsapp', 'label' => t('mobile.whatsapp', 'واتساب'), 'svg' => true];
    }
    if ($c['map_url']) {
        $items[] = ['url' => $c['map_url'], 'icon' => 'heroicon-o-map-pin', 'label' => t('mobile.location', 'الموقع'), 'svg' => false];
    }
@endphp
<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white/95 backdrop-blur md:hidden dark:border-gray-800 dark:bg-gray-900/95"
     style="padding-bottom: env(safe-area-inset-bottom)" aria-label="{{ t('mobile.bar', 'اختصارات') }}">
    <div class="grid h-16" style="grid-template-columns: repeat({{ count($items) }}, minmax(0, 1fr))">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @if (str_starts_with($item['url'], 'http')) target="_blank" rel="noopener" @endif
               class="flex flex-col items-center justify-center gap-1 text-xs font-semibold text-gray-600 hover:text-brand dark:text-gray-300">
                @svg($item['icon'], 'h-6 w-6' . ($item['svg'] ? ' fill-current' : ''))
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
