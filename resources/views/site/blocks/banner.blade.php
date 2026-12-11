{{-- بانر: عنوان + سطر + زرار (رابط أو واتساب) --}}
<section class="py-10">
    <div class="mx-auto max-w-7xl px-4">
        <div class="relative flex flex-col items-start gap-5 overflow-hidden rounded-(--site-rl) p-7 md:flex-row md:items-center md:p-10 {{ $bg ?: 'bg-brand text-white' }}">
            <div aria-hidden="true" class="pointer-events-none absolute -left-16 -top-16 h-56 w-56 rounded-full border-[36px] border-white/10"></div>
            @if ($block->opt('icon'))
                <span class="relative inline-flex h-16 w-16 shrink-0 items-center justify-center rounded-2xl bg-white/15"><x-site-icon :name="$block->opt('icon')" class="h-9 w-9" /></span>
            @endif
            <div class="relative flex-1">
                @if ($block->title)<h2 class="text-2xl font-black md:text-3xl">{{ $block->title }}</h2>@endif
                @if ($block->subtitle)<p class="mt-1 opacity-85">{{ $block->subtitle }}</p>@endif
            </div>
            @if ($d['url'])
                <a href="{{ $d['url'] }}" @if (str_starts_with($d['url'], 'http')) target="_blank" rel="noopener" @endif
                   class="relative inline-flex min-h-12 items-center gap-2 rounded-(--site-r) bg-white px-6 font-black text-navy shadow-xl transition hover:-translate-y-0.5">
                    {{ $block->opt('button_label') ?: t('home.banner_button', 'كلّمنا دلوقتي') }}
                </a>
            @endif
        </div>
    </div>
</section>
