{{-- بانر: عنوان + سطر + زرار (رابط أو واتساب) --}}
<div class="hero" style="border-radius:var(--rl);background:var(--red)">
    <div class="wrap solo" style="padding-block:28px;display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:16px">
        <div style="display:flex;gap:14px;align-items:center">
            @if ($box->opt('icon'))<span class="ic2" style="background:rgba(255,255,255,.15);color:#fff;width:56px;height:56px"><x-site-icon :name="$box->opt('icon')" /></span>@endif
            <div>
                <h2 style="font-size:clamp(20px,2.6vw,28px)">{{ $box->opt('title') }}</h2>
                @if ($box->opt('sub'))<p class="sub" style="color:#fff;opacity:.9">{{ $box->opt('sub') }}</p>@endif
            </div>
        </div>
        @if ($d['url'])
            <a class="btn" style="background:#fff;color:var(--red-t)" href="{{ $d['url'] }}" @if (str_starts_with($d['url'], 'http')) target="_blank" rel="noopener" @endif>
                {{ $box->opt('button_label') ?: t('home.banner_button', 'كلّمنا دلوقتي') }}</a>
        @endif
    </div>
</div>
