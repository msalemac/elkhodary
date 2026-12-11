{{-- ⑥ ليه إحنا — مميزات بأيقونات (أحلى على خلفية غامقة) --}}
@php
    $cols = [1 => 'md:grid-cols-1', 2 => 'md:grid-cols-2'][count($d['items'])] ?? 'md:grid-cols-3';
@endphp
<section class="py-14">
    <div class="mx-auto max-w-7xl px-4">
        <div class="relative overflow-hidden rounded-(--site-rl) p-7 md:p-12 {{ $bg ?: 'bg-white dark:bg-gray-900' }}">
            <div aria-hidden="true" class="pointer-events-none absolute -right-24 -top-24 h-72 w-72 rounded-full border-[40px] border-brand/15"></div>
            <div class="relative">
                @include('site.blocks._heading')
                <div class="grid gap-7 {{ $cols }}">
                    @foreach ($d['items'] as $item)
                        <div class="flex gap-4 md:flex-col">
                            <span class="inline-flex h-13 w-13 shrink-0 items-center justify-center rounded-2xl {{ $onDark ? 'bg-white/10 text-white' : 'bg-brand/10 text-brand' }}">
                                <x-site-icon :name="$item['icon'] ?? 'seal-check'" class="h-7 w-7" />
                            </span>
                            <span>
                                <strong class="block text-lg">{{ $item['title'] }}</strong>
                                @if (! empty($item['text']))
                                    <span class="mt-1 block text-sm {{ $onDark ? 'text-white/70' : 'text-gray-600 dark:text-gray-400' }}">{{ $item['text'] }}</span>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
</section>
