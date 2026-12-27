{{-- 🎬 الفيديوهات (H-1) — كلها أو منصة واحدة بأيقونتها ولونها · شريط بيتسحب + أسهم · يوتيوب بيتحمّل لما تدوس بس (أخف) --}}
@php
    $look = $d['look'];
    $sources = \Modules\System\Settings\VideoSettings::sources();
    $looks = \Modules\System\Settings\VideoSettings::PLATFORM_LOOK;
    $title = $box->opt('title') ?: ($d['name'] ? t('videos.on', 'فيديوهاتنا على :platform', ['platform' => $d['name']]) : ($d['title'] ?: t('videos.latest', 'أحدث فيديوهاتنا')));
@endphp
<div data-vbox>
<div class="head vhead">
    <div>
        <h2>@if ($look)<span class="vplat" style="background:{{ $look['color'] }}"><x-site-icon :name="$look['icon']" weight="fill" /></span>@endif{{ $title }}</h2>
        @if ($box->opt('lead'))<p class="lead">{{ $box->opt('lead') }}</p>@endif
    </div>
    <div class="vtools">
        @if ($d['follow'])
            <a class="btn b-soft" href="{{ $d['follow']['url'] }}" target="_blank" rel="noopener">{{ t('videos.follow', 'تابعنا') }}</a>
        @endif
        @if (count($d['items']) > 3)
            <button class="vnav" type="button" data-vnav="prev" aria-label="{{ t('videos.prev', 'السابق') }}"><x-site-icon name="caret-right" /></button>
            <button class="vnav" type="button" data-vnav="next" aria-label="{{ t('videos.next', 'التالي') }}"><x-site-icon name="caret-left" /></button>
        @endif
    </div>
</div>
<div class="vtrack" data-vtrack>
    @foreach ($d['items'] as $video)
        @php
            $src = $video['source'] ?? '';
            $yt = $src === 'youtube' ? \Modules\System\Settings\VideoSettings::youtubeId($video['url'] ?? null) : null;
            $l = $looks[$src] ?? ['icon' => 'play-circle', 'color' => '#DC2626'];
        @endphp
        <article class="vcard">
            <div class="vmedia">
                @if ($yt)
                    <button type="button" class="vyt" data-yt="{{ $yt }}" aria-label="{{ t('videos.play', 'شغّل') }}: {{ $video['title'] }}">
                        <img src="https://i.ytimg.com/vi/{{ $yt }}/hqdefault.jpg" width="480" height="360" alt="{{ $video['title'] }}" loading="lazy">
                        <span class="vplay"><x-site-icon name="play" weight="fill" /></span>
                    </button>
                @elseif (! empty($video['thumb']))
                    {{-- V-3: إنستجرام/تيك توك أوتوماتيك — الغلاف + زرار تشغيل بيفتح الفيديو عندهم --}}
                    <a class="vyt" href="{{ $video['url'] }}" target="_blank" rel="noopener" aria-label="{{ t('videos.play', 'شغّل') }}: {{ $video['title'] }}">
                        <img src="{{ $video['thumb'] }}" @imgsize($video['thumb']) alt="{{ $video['title'] }}" loading="lazy" referrerpolicy="no-referrer">
                        <span class="vplay" style="background:{{ \Modules\System\Support\Brand::forWhiteText($l['color']) }}"><x-site-icon :name="$l['icon']" weight="fill" /></span>
                    </a>
                @elseif ($src === 'file' && ! empty($video['file']))
                    <video src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($video['file']) }}" controls preload="metadata" playsinline></video>
                @else
                    <a class="vlink" href="{{ $video['url'] }}" target="_blank" rel="noopener" style="background:{{ \Modules\System\Support\Brand::forWhiteText($l['color']) }}">
                        <x-site-icon :name="$l['icon']" weight="fill" />
                        <span>{{ t('videos.watch_on', 'شاهد على :platform', ['platform' => $sources[$src] ?? '']) }}</span>
                    </a>
                @endif
            </div>
            <h3>{{ $video['title'] }}</h3>
        </article>
    @endforeach
</div>
</div>
