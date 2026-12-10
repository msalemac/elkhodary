{{-- شريط الموبايل السفلي: أهم 4 أفعال (اللي مالوش بيانات بيختفي) --}}
@php
    $c = $site['contact'];
    $items = [['url' => route('home'), 'icon' => 'house', 'label' => t('mobile.home', 'الرئيسية'), 'main' => false]];
    if ($c['phones']) {
        $items[] = ['url' => 'tel:' . preg_replace('/[^\d+]/', '', $c['phones'][0]['number']), 'icon' => 'phone', 'label' => t('mobile.call', 'اتصل'), 'main' => false];
    }
    if ($c['whatsapp']) {
        $items[] = ['url' => $c['whatsapp'][0]['link'], 'icon' => 'whatsapp-logo', 'label' => t('mobile.whatsapp', 'واتساب'), 'main' => true];
    }
    if ($c['map_url']) {
        $items[] = ['url' => $c['map_url'], 'icon' => 'map-pin', 'label' => t('mobile.location', 'الموقع'), 'main' => false];
    }
@endphp
<nav class="fixed inset-x-3 bottom-3 z-40 rounded-3xl bg-white/90 shadow-2xl shadow-black/15 ring-1 ring-gray-200/70 backdrop-blur-xl md:hidden dark:bg-gray-900/90 dark:ring-white/10"
     style="margin-bottom: env(safe-area-inset-bottom)" aria-label="{{ t('mobile.bar', 'اختصارات') }}">
    <div class="grid h-16" style="grid-template-columns: repeat({{ count($items) }}, minmax(0, 1fr))">
        @foreach ($items as $item)
            <a href="{{ $item['url'] }}" @if (str_starts_with($item['url'], 'http')) target="_blank" rel="noopener" @endif
               class="flex flex-col items-center justify-center gap-0.5 text-[11px] font-bold {{ $item['main'] ? 'text-brand' : 'text-gray-600 dark:text-gray-300' }}">
                <span class="inline-flex h-8 w-8 items-center justify-center rounded-xl {{ $item['main'] ? 'bg-brand text-white shadow-md shadow-brand/30' : '' }}">
                    <x-site-icon :name="$item['icon']" :weight="$item['main'] ? 'fill' : null" class="h-6 w-6" />
                </span>
                <span>{{ $item['label'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
