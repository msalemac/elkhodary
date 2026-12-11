{{-- ③ الأقسام — من الكتالوج (الأقسام الرئيسية الظاهرة) بأيقوناتها --}}
<section class="py-14 {{ $bg }}">
    <div class="mx-auto max-w-7xl px-4">
        @include('site.blocks._heading')
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($d['items'] as $cat)
                <a href="{{ $cat['url'] ?? '#' }}" @if (str_starts_with((string) $cat['url'], 'http')) target="_blank" rel="noopener" @endif
                   style="--c: {{ $cat['color'] }}"
                   class="group relative flex min-h-48 flex-col justify-between overflow-hidden rounded-(--site-rl) bg-[color-mix(in_srgb,var(--c)_8%,white)] p-6 text-gray-900 transition hover:-translate-y-1 dark:bg-[color-mix(in_srgb,var(--c)_14%,transparent)] dark:text-gray-100">
                    <span aria-hidden="true" class="absolute -bottom-10 -left-10 h-44 w-44 rounded-full border-[28px] border-[color-mix(in_srgb,var(--c)_14%,transparent)]"></span>
                    <span class="relative inline-flex h-16 w-16 items-center justify-center rounded-2xl bg-(--c) text-white shadow-[0_14px_28px_color-mix(in_srgb,var(--c)_40%,transparent)]">
                        <x-site-icon :name="$cat['icon'] ?: 'squares-four'" class="h-9 w-9" />
                    </span>
                    <span class="relative mt-6">
                        <strong class="block text-2xl font-black">{{ $cat['name'] }}</strong>
                        @if ($cat['text'])
                            <span class="mt-1 line-clamp-2 block font-semibold text-gray-600 dark:text-gray-300">{{ $cat['text'] }}</span>
                        @endif
                    </span>
                </a>
            @endforeach
        </div>
    </div>
</section>
