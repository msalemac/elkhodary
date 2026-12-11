{{-- ④ أصناف مميزة — المتاحة (المميّزة الأول)، ومن غير أسعار: الطلب على واتساب بالاسم والكود --}}
<section class="py-14 {{ $bg }}">
    <div class="mx-auto max-w-7xl px-4">
        @include('site.blocks._heading')
        <div class="grid grid-cols-2 gap-3 md:gap-5 lg:grid-cols-4">
            @foreach ($d['items'] as $item)
                <article class="flex flex-col overflow-hidden rounded-(--site-rl) bg-white text-gray-900 shadow-(--site-shadow) ring-1 ring-gray-200/70 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10">
                    <a href="{{ $item['url'] ?? $item['wa'] }}" @if (! $item['url']) target="_blank" rel="noopener" @endif class="relative block aspect-square bg-gray-100 dark:bg-white/5">
                        @if ($item['image'])
                            <img src="{{ $item['image'] }}" alt="{{ $item['title'] }}" loading="lazy" class="h-full w-full object-cover">
                        @else
                            <span class="flex h-full w-full items-center justify-center text-gray-300 dark:text-gray-600"><x-site-icon name="tire" class="h-16 w-16" /></span>
                        @endif
                        @if ($item['badge'])
                            <span class="absolute right-2.5 top-2.5 rounded-full px-2.5 py-0.5 text-xs font-extrabold text-white" style="background: {{ $item['badge_color'] }}">{{ $item['badge'] }}</span>
                        @endif
                    </a>
                    <div class="flex flex-1 flex-col gap-1 p-3 md:p-4">
                        @if ($item['brand'])
                            <span class="text-xs font-bold text-gray-500">{{ $item['brand'] }}</span>
                        @endif
                        <strong class="line-clamp-2 text-sm leading-6 md:text-base">{{ $item['title'] }}</strong>
                        @if ($item['wa'])
                            <a href="{{ $item['wa'] }}" target="_blank" rel="noopener"
                               class="mt-auto inline-flex min-h-11 items-center justify-center gap-1.5 rounded-(--site-r) bg-navy px-3 pt-0 text-sm font-extrabold text-white transition hover:bg-brand md:mt-3">
                                <x-site-icon name="whatsapp-logo" weight="fill" class="h-5 w-5" /> {{ $block->opt('button_label') ?: t('home.order_whatsapp', 'اطلب على واتساب') }}
                            </a>
                        @endif
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
