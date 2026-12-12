{{-- الواجهة (النموذج): سطر صغير · عنوان بكلمة ملوّنة · وصف · شارات الثقة · واتساب + زرار · العجلة المتحركة بالليزر --}}
@php
    $title = e($box->opt('title', ''));
    $hl = $box->opt('highlight');
    if ($hl && str_contains($title, e($hl))) {
        $title = str_replace(e($hl), '<em>' . e($hl) . '</em>', $title);
    }
    $wheel = (bool) $box->opt('wheel', true);
@endphp
<section class="hero" @if ($inline) style="border-radius:var(--rl)" @endif>
    <div class="wrap {{ $wheel && ! $inline ? '' : 'solo' }}">
        <div>
            @if ($box->opt('tag'))<p class="tag">{{ $box->opt('tag') }}</p>@endif
            <h1>{!! $title !!}</h1>
            @if ($box->opt('sub'))<p class="sub">{{ $box->opt('sub') }}</p>@endif
            @if ($box->opt('trust'))
                <div class="trust">@foreach ((array) $box->opt('trust') as $t)<span>{{ $t }}</span>@endforeach</div>
            @endif
            <div class="ctas">
                @if ($box->opt('whatsapp', true) && $d['wa'])
                    <a class="btn b-wa" href="{{ $d['wa'] }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.hero.whatsapp', 'اسأل على واتساب') }}</a>
                @endif
                @if ($box->opt('button_label') && $box->opt('button_url'))
                    <a class="btn b-line" href="{{ $box->opt('button_url') }}" style="color:#fff">{{ $box->opt('button_label') }}</a>
                @endif
            </div>
        </div>
        @if ($wheel && ! $inline)
            <div class="wheel" aria-hidden="true">
                <svg viewBox="0 0 400 400"><defs><radialGradient id="tg" cx="50%" cy="45%" r="55%"><stop offset="72%" stop-color="#1e2023"/><stop offset="100%" stop-color="#0a0b0c"/></radialGradient><linearGradient id="rg" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#f4f4f5"/><stop offset=".55" stop-color="#9ca3af"/><stop offset="1" stop-color="#4b5563"/></linearGradient><linearGradient id="lz" x1="0" x2="1"><stop offset="0" stop-color="var(--red)" stop-opacity="0"/><stop offset=".5" stop-color="var(--red)"/><stop offset="1" stop-color="var(--red)" stop-opacity="0"/></linearGradient></defs>
                    <ellipse cx="200" cy="384" rx="150" ry="12" fill="#000" opacity=".6"/><circle cx="200" cy="200" r="184" fill="url(#tg)"/>
                    <g class="spin">
                        @for ($i = 0; $i < 36; $i++)<path d="M195 14h10l3 24h-16z" fill="#2c2f33" transform="rotate({{ $i * 10 }} 200 200)"/>@endfor
                        <circle cx="200" cy="200" r="122" fill="url(#rg)"/><circle cx="200" cy="200" r="108" fill="#121315"/>
                        @for ($i = 0; $i < 5; $i++)<path d="M193 92h14l12 70h-38z" fill="url(#rg)" transform="rotate({{ $i * 72 }} 200 200)"/>@endfor
                        <circle cx="200" cy="200" r="30" fill="url(#rg)"/><circle cx="200" cy="200" r="12" fill="var(--red)"/><rect x="196" y="86" width="8" height="16" rx="3" fill="var(--red)"/>
                    </g>
                    <g class="laser"><rect x="0" y="198" width="400" height="4" fill="url(#lz)"/><rect x="198" y="0" width="4" height="400" fill="url(#lz)"/></g>
                </svg>
            </div>
        @endif
    </div>
</section>
