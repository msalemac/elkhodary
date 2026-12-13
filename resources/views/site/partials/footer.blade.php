{{-- 🛞 الفوتر (النموذج المعتمد): عن المركز + طرق الدفع · روابط (القوائم ← الفوتر) · التواصل والمواعيد --}}
@php
    $look = $site['look'];
    $contact = $site['contact'];
    $hours = $contact['hours'];
    $pay = array_filter(array_map('trim', explode('،', t('store.footer.payments', 'كاش،Visa،Mastercard،ميزة،تقسيط في المركز'))));
@endphp
<footer class="s-footer">
    <div class="wrap">
        <div>
            @if ($site['logo_dark'] ?: $site['logo'])
                <img src="{{ $site['logo_dark'] ?: $site['logo'] }}" alt="{{ $site['name'] }}">
            @else
                <h4 style="font-size:22px">{{ $site['name'] }}</h4>
            @endif
            @if ($site['description'])<p style="margin-top:10px">{{ $site['description'] }}</p>@endif
            @if ($pay)
                <div class="payicons">@foreach ($pay as $p)<span>{{ $p }}</span>@endforeach</div>
            @endif
            @if ($review = $site['store']?->review_url ?? null)
                <a class="btn b-line review" href="{{ $review }}" target="_blank" rel="noopener" style="margin-top:12px;color:#fff">⭐ {{ t('store.review', 'قيّمنا على جوجل') }}</a>
            @endif
            @if ($look['footer_social'] && $site['social'])
                <div class="soc">
                    @foreach ($site['social'] as $s)
                        <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $s['name'] }}"><x-site-icon :name="$s['icon']" /></a>
                    @endforeach
                </div>
            @endif
        </div>

        <div>
            @if (! empty($menus['footer']))
                <h4>{{ t('footer.links', 'روابط مهمة') }}</h4>
                @foreach ($menus['footer'] as $link)
                    <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>{{ $link['label'] }}</a>
                @endforeach
            @endif
        </div>

        <div>
            <h4>{{ t('footer.contact', 'تواصل معانا') }}</h4>
            @foreach ($contact['phones'] as $phone)
                <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}"><span class="ltr">{{ $phone['number'] }}</span></a>
            @endforeach
            @foreach ($contact['whatsapp'] as $wa)
                <a href="{{ $wa['link'] }}" target="_blank" rel="noopener">{{ t('store.whatsapp', 'واتساب') }} · {{ $wa['label'] }}</a>
            @endforeach
            @if ($contact['address'])
                <a @if ($contact['map_url']) href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" @endif>{{ $contact['address'] }}</a>
            @endif
            @if ($look['footer_hours'] && $hours['list'])
                <div class="hours-mini" style="margin-top:10px">
                    @foreach ($hours['list'] as $day)
                        <div class="{{ $day['today'] ? 'today' : '' }}"><span>{{ $day['day'] }}</span><span>{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span></div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>
    <div class="copy">{{ $look['copyright'] ?: '© ' . now()->year . ' ' . $site['name'] }}
        {{-- R-4: 🔒 وضع الأسعار (على الشمال · من غير كلمة) — بيتخفى من الإعدادات --}}
        @if (class_exists(\Modules\Reports\PriceMode\PriceMode::class) && \Modules\Reports\PriceMode\PriceMode::enabled() && \Modules\Reports\PriceMode\PriceMode::settings()?->show_footer_icon)
            <a class="pm-lock" href="{{ url('price-mode') }}?back={{ urlencode('/' . ltrim(request()->path(), '/')) }}" rel="nofollow" aria-label="🔒" style="float:left">🔒</a>
        @endif
    </div>
</footer>
@if (class_exists(\Modules\Reports\PriceMode\PriceMode::class) && \Modules\Reports\PriceMode\PriceMode::enabled())
    <link rel="stylesheet" href="{{ asset('css/price-mode.css') }}?v={{ @filemtime(public_path('css/price-mode.css')) }}">
    <script src="{{ asset('js/price-mode.js') }}?v={{ @filemtime(public_path('js/price-mode.js')) }}" defer></script>
@endif
