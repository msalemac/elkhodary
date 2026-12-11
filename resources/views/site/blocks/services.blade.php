{{-- ② الخدمات — كروت بأيقونات ملوّنة بارزة (ممكن تركب على الواجهة) --}}
@php
    $overlap = $block->opt('overlap') && ! $first;
    $cols = [1 => 'lg:grid-cols-1', 2 => 'lg:grid-cols-2', 3 => 'lg:grid-cols-3'][count($d['items'])] ?? 'lg:grid-cols-4';
@endphp
<section class="{{ $bg }} {{ $overlap ? 'pb-14' : 'py-14' }}">
    <div class="relative z-10 mx-auto max-w-7xl px-4 {{ $overlap ? '-mt-12 md:-mt-16' : '' }}">
        @include('site.blocks._heading')
        <div class="grid gap-4 sm:grid-cols-2 {{ $cols }}">
            @foreach ($d['items'] as $item)
                <div class="flex flex-col gap-3 rounded-(--site-rl) bg-white p-5 text-gray-900 shadow-(--site-shadow-lg) ring-1 ring-gray-200/60 dark:bg-gray-900 dark:text-gray-100 dark:ring-white/10">
                    <span class="inline-flex h-14 w-14 items-center justify-center rounded-2xl text-white"
                          style="background: {{ $item['color'] }}; box-shadow: 0 10px 22px color-mix(in srgb, {{ $item['color'] }} 38%, transparent)">
                        <x-site-icon :name="$item['icon'] ?? 'wrench'" class="h-7 w-7" />
                    </span>
                    <strong class="text-lg">{{ $item['title'] }}</strong>
                    @if (! empty($item['text']))
                        <span class="text-sm text-gray-600 dark:text-gray-400">{{ $item['text'] }}</span>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</section>
