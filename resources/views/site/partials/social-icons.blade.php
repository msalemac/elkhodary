<div class="flex flex-wrap gap-2.5">
    @foreach ($site['social'] as $link)
        <a href="{{ $link['url'] }}" target="_blank" rel="noopener" title="{{ $link['name'] }}" aria-label="{{ $link['name'] }}"
           class="inline-flex h-11 w-11 items-center justify-center rounded-2xl bg-white/10 text-white ring-1 ring-white/10 transition hover:-translate-y-1 hover:bg-brand hover:ring-brand hover:shadow-lg hover:shadow-brand/30">
            <x-site-icon :name="$link['icon']" weight="fill" class="h-5 w-5" />
        </a>
    @endforeach
</div>
