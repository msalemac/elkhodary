{{-- 📸 كارت شغلانة (S-5) — الصور شريط بيتسحب + فيديو --}}
@php($imgs = array_values((array) $job->images))
<article class="job" id="job{{ $job->id }}">
    @if ($imgs)
        <div class="job-strip">@foreach ($imgs as $k => $p)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($p) }}" alt="{{ $job->title }} {{ $k + 1 }}" loading="lazy">@endforeach</div>
        @if (count($imgs) > 1)<span class="job-n">{{ count($imgs) }} 📷</span>@endif
    @elseif ($yid = $job->youtubeId())
        <img class="job-yt" src="https://i.ytimg.com/vi/{{ $yid }}/hqdefault.jpg" alt="{{ $job->title }}" loading="lazy">
    @endif
    <div class="job-b">
        <b>{{ $job->title }}</b>
        @if ($job->car_label)<span class="note"><x-site-icon name="car" /> {{ $job->car_label }}</span>@endif
        @if ($job->summary)<p>{{ $job->summary }}</p>@endif
        <div class="chips">
            @if ($job->service)<a href="{{ $job->service->url() }}">{{ $job->service->name }}</a>@endif
            @if (($withItem ?? true) && $job->item)<a href="{{ \Modules\Catalog\Support\Storefront::itemUrl($job->item) }}">{{ $job->item->code }}</a>@endif
            @if ($yid = $job->youtubeId())<a href="https://www.youtube.com/watch?v={{ $yid }}" target="_blank" rel="noopener">▶ {{ t('jobs.video', 'الفيديو') }}</a>@endif
        </div>
    </div>
</article>
