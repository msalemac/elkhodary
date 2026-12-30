{{-- 📸 كارت شغلانة (S-5) — الصور شريط بيتسحب + فيديو --}}
@php($imgs = array_values((array) $job->images))
<article class="job" id="job{{ $job->id }}">
    @if ($imgs)
        <a class="job-strip" href="{{ $job->url() }}" aria-label="{{ $job->title }}">@foreach ($imgs as $k => $p)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($p) }}" @imgsize(\Modules\Content\Support\Blocks::storageUrl($p)) alt="{{ $job->title }} {{ $k + 1 }}" loading="lazy">@endforeach</a>
        {{-- H-2: عدد الصور + فيديو --}}
        <span class="job-n">@if (count($imgs) > 1)<x-site-icon name="images" weight="fill" /> {{ count($imgs) }}@endif @if ($job->youtubeId())<x-site-icon name="play-circle" weight="fill" />@endif</span>
    @elseif ($yid = $job->youtubeId())
        <a href="{{ $job->url() }}"><img class="job-yt" src="https://i.ytimg.com/vi/{{ $yid }}/hqdefault.jpg" width="480" height="360" alt="{{ $job->title }}" loading="lazy"></a>
    @endif
    <div class="job-b">
        <b><a href="{{ $job->url() }}" class="job-t">{{ $job->title }}</a></b>
        @if ($job->car_label || $job->car)<span class="note"><x-site-icon name="car" /> {{ $job->car_label ?: $job->car?->label() }}</span>@endif
        @if ($job->summary)<p>{{ $job->summary }}</p>@endif
        <div class="chips">
            <a href="{{ $job->url() }}" class="on">{{ t('jobs.details', 'التفاصيل') }}</a>
            @if ($job->service)<a href="{{ $job->service->url() }}">{{ $job->service->name }}</a>@endif
            @if (($withItem ?? true) && $job->item)<a href="{{ \Modules\Catalog\Support\Storefront::itemUrl($job->item) }}">{{ $job->item->code }}</a>@endif
            @if ($yid = $job->youtubeId())<a href="https://www.youtube.com/watch?v={{ $yid }}" target="_blank" rel="noopener">▶ {{ t('jobs.video', 'الفيديو') }}</a>@endif
        </div>
    </div>
</article>
