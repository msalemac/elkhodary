{{-- ⑤ الماركات — لوجو لو موجود، وإلا الاسم --}}
<section class="py-12 {{ $bg }}">
    <div class="mx-auto max-w-7xl px-4">
        @include('site.blocks._heading')
        <div class="flex flex-wrap items-center justify-center gap-3 rounded-(--site-rl) p-4 ring-1 ring-gray-200/70 md:justify-between md:p-6 dark:ring-white/10" dir="ltr">
            @foreach ($d['items'] as $brand)
                @if ($brand['logo'])
                    <img src="{{ $brand['logo'] }}" alt="{{ $brand['name'] }}" loading="lazy" class="h-10 w-auto max-w-32 object-contain opacity-80 grayscale transition hover:opacity-100 hover:grayscale-0">
                @else
                    <span class="px-2 text-lg font-black uppercase tracking-wide {{ $onDark ? 'text-white/80' : 'text-gray-600 dark:text-gray-300' }}">{{ $brand['name'] }}</span>
                @endif
            @endforeach
        </div>
    </div>
</section>
