{{-- عنوان البلوك: سطر صغير + عنوان + وصف + رابط جانبي (اختياري) --}}
@if ($block->eyebrow || $block->title || $block->subtitle)
    <div class="mb-8 flex flex-wrap items-end justify-between gap-3">
        <div>
            @if ($block->eyebrow)
                <span class="text-sm font-extrabold {{ $onDark ? 'text-white/70' : 'text-brand' }}">{{ $block->eyebrow }}</span>
            @endif
            @if ($block->title)
                <h2 class="mt-0.5 text-2xl font-black md:text-4xl">{{ $block->title }}</h2>
            @endif
            @if ($block->subtitle)
                <p class="mt-2 max-w-2xl {{ $onDark ? 'text-white/75' : 'text-gray-600 dark:text-gray-400' }}">{{ $block->subtitle }}</p>
            @endif
        </div>
        @isset($link)
            @if ($link)
                <a href="{{ $link['url'] }}" @if (str_starts_with($link['url'], 'http')) target="_blank" rel="noopener" @endif
                   class="inline-flex items-center gap-1 font-extrabold {{ $onDark ? 'text-white' : 'text-gray-700 hover:text-brand dark:text-gray-200' }}">
                    {{ $link['label'] }} <x-site-icon name="arrow-left" weight="bold" class="h-4 w-4" />
                </a>
            @endif
        @endisset
    </div>
@endif
