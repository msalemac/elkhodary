{{-- 📸 FIX-132: تفاصيل شغلانة — كل الصور (تكبير وسحب) + الفيديو + العربية/الخدمة/الصنف + شغل شبهه --}}
@extends('layouts.site')
@php
    $gallery = collect((array) $job->images)->map(fn ($p) => ['web' => $u = \Modules\Content\Support\Blocks::storageUrl($p), 'thumb' => $u, 'large' => $u])->values()->all();
    $yid = $job->youtubeId();
    $car = $job->car_label ?: $job->car?->label();
@endphp

@section('title', $job->title . ' — ' . t('jobs.title', 'شغل ركّبناه'))
@section('description', $job->summary ?: t('jobs.meta', ':title — صور حقيقية من المركز.', ['title' => $job->title]))
@if ($cover = $job->cover() ?: ($yid ? "https://i.ytimg.com/vi/{$yid}/hqdefault.jpg" : null))
    @section('og_image', $cover)
@endif

@section('content')
    <section class="band workpage jobpage">
        <div class="wrap">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><a href="{{ route('jobs.index') }}">{{ t('jobs.title', 'شغل ركّبناه') }}</a><span>›</span><span>{{ $job->title }}</span></nav>
            <div class="item">
                <div>
                    @if ($gallery)
                        <div class="gal" data-gallery="{{ json_encode($gallery) }}">
                            <div class="main" data-main role="button" tabindex="0" aria-label="{{ t('store.item.zoom', 'كبّر الصورة') }}">
                                <img src="{{ $gallery[0]['web'] }}" @imgsize($gallery[0]['web']) alt="{{ $job->title }}" fetchpriority="high">
                            </div>
                            @if (count($gallery) > 1)
                                <div class="thumbs">
                                    @foreach ($gallery as $i => $g)
                                        <button type="button" data-thumb="{{ $i }}" class="{{ $i === 0 ? 'on' : '' }}" aria-label="{{ t('store.item.photo', 'صورة :n', ['n' => $i + 1]) }}"><img src="{{ $g['thumb'] }}" alt="" loading="lazy"></button>
                                    @endforeach
                                </div>
                            @endif
                        </div>
                    @endif
                    @if ($yid)
                        <div class="box job-video">
                            <h3><x-site-icon name="play-circle" weight="fill" />{{ t('jobs.video', 'الفيديو') }}</h3>
                            <div class="vmedia"><button type="button" class="vyt" data-yt="{{ $yid }}" aria-label="{{ t('videos.play', 'شغّل') }}: {{ $job->title }}">
                                <img src="https://i.ytimg.com/vi/{{ $yid }}/hqdefault.jpg" width="480" height="360" alt="{{ $job->title }}" loading="lazy">
                                <span class="vplay"><x-site-icon name="play" weight="fill" /></span>
                            </button></div>
                        </div>
                    @endif
                </div>
                <div class="job-info">
                    <h1 class="pt">{{ $job->title }}</h1>
                    @if ($job->summary)<p class="lead">{{ $job->summary }}</p>@endif
                    <div class="box">
                        @if ($car)<div class="jrow"><x-site-icon name="car" /><span>{{ t('jobs.car', 'العربية') }}</span><b>{{ $car }}</b></div>@endif
                        @if ($job->service)<div class="jrow"><x-site-icon name="wrench" /><span>{{ t('jobs.service', 'الخدمة') }}</span><b><a href="{{ $job->service->url() }}">{{ $job->service->name }}</a></b></div>@endif
                        @if ($job->item)<div class="jrow"><x-site-icon name="tire" /><span>{{ t('jobs.item', 'الصنف') }}</span><b><a href="{{ \Modules\Catalog\Support\Storefront::itemUrl($job->item) }}">{{ $job->item->title }} · {{ $job->item->code }}</a></b></div>@endif
                        @if ($job->done_at)<div class="jrow"><x-site-icon name="calendar-check" /><span>{{ t('jobs.date', 'اتعمل') }}</span><b>{{ $job->done_at->translatedFormat('j F Y') }}</b></div>@endif
                    </div>
                    <div class="job-cta">
                        @if ($job->item)<a class="btn b-red" href="{{ \Modules\Catalog\Support\Storefront::itemUrl($job->item) }}">{{ t('jobs.see_item', 'شوف الصنف') }}</a>@endif
                        @if ($job->service)<a class="btn {{ $job->item ? 'b-line' : 'b-red' }}" href="{{ $job->service->url() }}">{{ t('jobs.see_service', 'عايز نفس الخدمة') }}</a>@endif
                        <a class="btn b-soft" href="{{ route('jobs.index') }}">{{ t('jobs.back', 'كل الشغل') }}</a>
                    </div>
                </div>
            </div>
            @if ($more->isNotEmpty())
                <h2 class="st" style="margin-top:26px">{{ t('jobs.more', 'شغل شبهه') }}</h2>
                <div class="job-grid">@foreach ($more as $m)@include('site.jobs.card', ['job' => $m])@endforeach</div>
            @endif
        </div>
    </section>
@endsection
