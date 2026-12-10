{{-- كارت فيديو: يوتيوب مدمج · MP4 مرفوع · غير كده لينك للمنصة --}}
@php
    $source = $video['source'] ?? '';
    $ytId = $source === 'youtube' ? \Modules\System\Settings\VideoSettings::youtubeId($video['url'] ?? null) : null;
    $sources = \Modules\System\Settings\VideoSettings::sources();
@endphp
<article class="overflow-hidden rounded-3xl bg-gray-50 shadow-sm ring-1 ring-gray-200/70 dark:bg-gray-800 dark:ring-white/10">
    <div class="aspect-video bg-black">
        @if ($ytId)
            <iframe src="https://www.youtube-nocookie.com/embed/{{ $ytId }}" class="h-full w-full border-0" loading="lazy"
                    title="{{ $video['title'] }}" allow="accelerometer; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>
        @elseif ($source === 'file' && ! empty($video['file']))
            <video src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video['file']) }}" class="h-full w-full" controls preload="metadata" playsinline></video>
        @else
            <a href="{{ $video['url'] }}" target="_blank" rel="noopener"
               class="flex h-full w-full flex-col items-center justify-center gap-3 bg-navy text-white hover:opacity-90">
                <x-site-icon name="play-circle" weight="fill" class="h-16 w-16 text-brand" />
                <span class="text-sm font-bold">{{ t('videos.watch_on', 'شاهد على :platform', ['platform' => $sources[$source] ?? '']) }}</span>
            </a>
        @endif
    </div>
    <h3 class="p-4 font-bold">{{ $video['title'] }}</h3>
</article>
