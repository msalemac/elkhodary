<div class="flex flex-wrap gap-2">
    @foreach ($site['social'] as $link)
        <a href="{{ $link['url'] }}" target="_blank" rel="noopener" title="{{ $link['name'] }}" aria-label="{{ $link['name'] }}"
           class="inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/10 text-white hover:bg-brand transition">
            @if ($link['icon'])
                @svg($link['icon'], 'h-5 w-5 fill-current')
            @else
                <x-heroicon-o-link class="h-5 w-5" />
            @endif
        </a>
    @endforeach
</div>
