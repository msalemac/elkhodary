{{-- الفيديوهات — من الإعدادات ← الفيديوهات --}}
<section id="videos" class="py-14 {{ $bg }}">
    <div class="mx-auto max-w-7xl px-4">
        @if ($block->title || $block->eyebrow)
            @include('site.blocks._heading')
        @else
            <h2 class="mb-8 text-2xl font-black md:text-4xl">{{ $d['title'] ?: t('home.videos_title', 'فيديوهات من المركز') }}</h2>
        @endif
        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach ($d['items'] as $video)
                @include('site.partials.video-card', ['video' => $video])
            @endforeach
        </div>
    </div>
</section>
