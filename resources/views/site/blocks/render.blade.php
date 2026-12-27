{{-- 🧱 البلوكات (S-2 — 01 §21) — كل بلوك فاضي بيستخبى · $ctx['title'] = اسم الصفحة (لرسالة واتساب) --}}
@php
    $u = fn ($p) => \Modules\Content\Support\Blocks::storageUrl($p);
    $waBase = $site['contact']['whatsapp'][0]['link'] ?? null;
@endphp
<div class="blocks">
@foreach ($blocks as $b)
    @php($d = (array) ($b['data'] ?? []))
    @switch($b['type'])
        @case('heading')
            @if (filled($d['text'] ?? null))
                @if (($d['level'] ?? 'h2') === 'h3')<h3 class="bk-h3">{{ $d['text'] }}</h3>@else<h2 class="bk-h2">{{ $d['text'] }}</h2>@endif
            @endif
            @break
        @case('text')
            @if (filled(strip_tags((string) ($d['html'] ?? ''))))<div class="bk-text page-content">{{ \Modules\Content\Support\Blocks::html($d['html'] ?? '') }}</div>@endif
            @break
        @case('bullets')
            @if ($lines = \Modules\Content\Support\Blocks::lines($d['items'] ?? ''))
                <div class="bk-bullets bk-{{ $d['style'] ?? 'check' }}">
                    @if (filled($d['title'] ?? null))<h3 class="bk-h3">{{ $d['title'] }}</h3>@endif
                    @if (($d['style'] ?? '') === 'steps')<ol>@else<ul>@endif
                    @foreach ($lines as $li)<li>{{ $li }}</li>@endforeach
                    @if (($d['style'] ?? '') === 'steps')</ol>@else</ul>@endif
                </div>
            @endif
            @break
        @case('image')
            @if ($src = $u($d['image'] ?? null))
                <figure class="bk-img"><img src="{{ $src }}" @imgsize($src) alt="{{ $d['caption'] ?? ($ctx['title'] ?? '') }}" loading="lazy">@if (filled($d['caption'] ?? null))<figcaption>{{ $d['caption'] }}</figcaption>@endif</figure>
            @endif
            @break
        @case('image_text')
            @if ($src = $u($d['image'] ?? null))
                <div class="bk-it {{ ($d['side'] ?? 'start') === 'end' ? 'is-end' : '' }}">
                    <img src="{{ $src }}" @imgsize($src) alt="{{ $d['title'] ?? '' }}" loading="lazy">
                    <div>@if (filled($d['title'] ?? null))<h3 class="bk-h3">{{ $d['title'] }}</h3>@endif
                        @if (filled($d['html'] ?? null))<div class="page-content">{{ \Modules\Content\Support\Blocks::html($d['html'] ?? '') }}</div>@endif</div>
                </div>
            @endif
            @break
        @case('before_after')
            @if (($a = $u($d['before'] ?? null)) && ($z = $u($d['after'] ?? null)))
                <figure class="bk-ba">
                    <div><img src="{{ $a }}" @imgsize($a) alt="قبل" loading="lazy"><span>{{ t('blocks.before', 'قبل') }}</span></div>
                    <div><img src="{{ $z }}" @imgsize($z) alt="بعد" loading="lazy"><span>{{ t('blocks.after', 'بعد') }}</span></div>
                    @if (filled($d['caption'] ?? null))<figcaption>{{ $d['caption'] }}</figcaption>@endif
                </figure>
            @endif
            @break
        @case('video')
            @if ($yid = \Modules\System\Settings\VideoSettings::youtubeId($d['url'] ?? null))
                <figure class="bk-video">
                    <iframe src="https://www.youtube-nocookie.com/embed/{{ $yid }}" title="{{ $d['caption'] ?? 'فيديو' }}" loading="lazy" allowfullscreen
                            allow="accelerometer; encrypted-media; gyroscope; picture-in-picture"></iframe>
                    @if (filled($d['caption'] ?? null))<figcaption>{{ $d['caption'] }}</figcaption>@endif
                </figure>
            @endif
            @break
        @case('faq')
            @if ($items = array_filter((array) ($d['items'] ?? []), fn ($i) => filled($i['q'] ?? null)))
                <div class="bk-faq">
                    @if (filled($d['title'] ?? null))<h3 class="bk-h3">{{ $d['title'] }}</h3>@endif
                    @foreach ($items as $i)<details><summary>{{ $i['q'] }}</summary><p>{!! nl2br(e($i['a'] ?? '')) !!}</p></details>@endforeach
                </div>
            @endif
            @break
        @case('cta')
            @php($url = filled($d['url'] ?? null) ? $d['url'] : ($waBase ? $waBase . (str_contains($waBase, '?') ? '&' : '?') . 'text=' . rawurlencode(t('blocks.cta_msg', 'السلام عليكم، عايز أستفسر عن') . ' ' . ($ctx['title'] ?? '')) : null))
            @if ($url)
                <div class="ask-strip bk-cta">
                    <div><b>{{ $d['title'] ?: t('blocks.cta_title', 'عندك سؤال؟') }}</b>@if (filled($d['text'] ?? null))<p class="note">{{ $d['text'] }}</p>@endif</div>
                    <a class="btn b-wa" href="{{ $url }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ $d['button'] ?: t('store.whatsapp', 'واتساب') }}</a>
                </div>
            @endif
            @break
        {{-- @@CASES@@ --}}
        @default
            @includeIf('site.blocks.' . $b['type'], ['d' => $d, 'ctx' => $ctx])
    @endswitch
@endforeach
</div>
