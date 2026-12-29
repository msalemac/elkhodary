{{-- 🛞 الفوتر: عن المركز + طرق الدفع · روابط (المظهر ← القوايم ← الفوتر) · التواصل والمواعيد — كل جزء بيتخفى من المظهر ← المظهر ← الفوتر --}}
@php
    $look = $site['look'];
    $contact = $site['contact'];
    $hours = $contact['hours'];
    $pay = ($look['footer_payments'] ?? true) ? array_filter(array_map('trim', explode('،', t('store.footer.payments', 'كاش،Visa،Mastercard،ميزة،تقسيط في المركز')))) : [];
    // FIX-76: أيقونة لكل رابط — من القايمة، ولو فاضية بتتختار من الاسم
    $guess = static function (string $label): string {
        foreach ([
            'نحن|عنّا|عنا' => 'info', 'ضمان|استبدال' => 'shield-check', 'خصوصي' => 'lock', 'شروط|أحكام' => 'scroll',
            'شحن|توصيل' => 'truck', 'أسئلة|سؤال' => 'question', 'تواصل|اتصل' => 'phone', 'خدم' => 'wrench',
            'حاسب|مقاس' => 'calculator', 'بيع|طقمك' => 'hand-coins', 'شرك|أسطول|أساطيل' => 'buildings',
            'عروض|خصم' => 'percent', 'حجز|ميعاد' => 'calendar-check', 'شغل|ركّبناه|ركبناه' => 'camera', 'جنط|جنوط' => 'circle-notch', 'كاوتش' => 'tire',
        ] as $re => $icon) {
            if (preg_match('/' . $re . '/u', $label)) {
                return $icon;
            }
        }

        return 'arrow-up-left';
    };
@endphp
<footer class="s-footer">
    <div class="wrap">
        <div class="f-about">
            @if ($site['logo_dark'] ?: $site['logo'])
                <img src="{{ $site['logo_dark'] ?: $site['logo'] }}" @imgsize($site['logo_dark'] ?: $site['logo']) alt="{{ $site['name'] }}">
            @else
                <h4 style="font-size:22px">{{ $site['name'] }}</h4>
            @endif
            @if ($site['description'])<p>{{ $site['description'] }}</p>@endif
            @if ($pay)
                <div class="payicons"><x-site-icon name="credit-card" />@foreach ($pay as $p)<span>{{ $p }}</span>@endforeach</div>
            @endif
            @if (($look['footer_review'] ?? true) && ($review = $site['store']?->review_url ?? null))
                <a class="f-review" href="{{ $review }}" target="_blank" rel="noopener"><span>⭐⭐⭐⭐⭐</span>{{ t('store.review', 'قيّمنا على جوجل') }}</a>
            @endif
            @if ($look['footer_social'] && $site['social'])
                <div class="soc">
                    @foreach ($site['social'] as $s)
                        <a href="{{ $s['url'] }}" target="_blank" rel="noopener" aria-label="{{ $s['name'] }}"><x-site-icon :name="$s['icon']" /></a>
                    @endforeach
                </div>
            @endif
        </div>

        @if (! empty($menus['footer']))
            <nav aria-label="{{ t('footer.links', 'روابط مهمة') }}">
                <h4>{{ t('footer.links', 'روابط مهمة') }}</h4>
                <div class="f-links">
                    @foreach ($menus['footer'] as $link)
                        <a href="{{ $link['url'] }}" @if ($link['new_tab']) target="_blank" rel="noopener" @endif>
                            <i><x-site-icon :name="$link['icon'] ?: $guess($link['label'])" /></i><span>{{ $link['label'] }}</span>
                        </a>
                    @endforeach
                </div>
            </nav>
        @endif

        <div>
            <h4>{{ t('footer.contact', 'تواصل معانا') }}</h4>
            <div class="f-contact">
                @foreach ($contact['phones'] as $phone)
                    <a href="tel:{{ preg_replace('/[^\d+]/', '', $phone['number']) }}"><i><x-site-icon name="phone" /></i><span class="ltr">{{ $phone['number'] }}</span></a>
                @endforeach
                @foreach ($contact['whatsapp'] as $wa)
                    <a href="{{ $wa['link'] }}" target="_blank" rel="noopener"><i class="wa"><x-site-icon name="whatsapp-logo" /></i><span>{{ t('store.whatsapp', 'واتساب') }}@if ($wa['label'])<small> · {{ $wa['label'] }}</small>@endif</span></a>
                @endforeach
                @if ($contact['address'])
                    <a @if ($contact['map_url']) href="{{ $contact['map_url'] }}" target="_blank" rel="noopener" @endif><i><x-site-icon name="map-pin" /></i><span>{{ $contact['address'] }}</span></a>
                @endif
            </div>
            @if (($look['footer_map'] ?? false) && ($contact['map_frame'] || $contact['map_url']))
                {{-- FIX-120: خريطة صغيرة متجاوبة + زرار يفتحها في تطبيق الخرايط --}}
                <div class="f-mapbox">
                    @if ($contact['map_frame'])<iframe src="{{ $contact['map_frame'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}"></iframe>@endif
                    @if ($contact['map_url'])<a class="f-map" href="{{ $contact['map_url'] }}" target="_blank" rel="noopener"><x-site-icon name="map-trifold" /> {{ t('footer.map', 'افتح الموقع على الخريطة') }}</a>@endif
                </div>
            @endif
            @if ($look['footer_hours'] && $hours['list'])
                <div class="f-hours">
                    <b><x-site-icon name="clock" /> {{ t('footer.hours', 'مواعيد العمل') }}</b>
                    <div class="hours-mini">
                        @foreach ($hours['list'] as $day)
                            <div class="{{ $day['today'] ? 'today' : '' }}"><span>{{ $day['day'] }}</span><span>{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span></div>
                        @endforeach
                    </div>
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
