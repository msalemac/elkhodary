{{-- التواصل (النموذج): أرقام وواتساب وعنوان ومواعيد + الخريطة — من الإعدادات ← التواصل --}}
@php
    $c = $d['contact'];
    $hours = $c['hours'];
    $today = collect($hours['list'])->firstWhere('today', true);
@endphp
<section class="band visit" @if ($inline) style="border-radius:var(--rl)" @endif>
    <div class="wrap">
        @include('site.home.boxes._head', ['light' => true])
        @if ($hours['open_now'] === false)
            <div class="after-hours">{{ t('store.after_hours', 'إحنا خارج مواعيد العمل دلوقتي. سيب رسالتك وهنرد عليك أول ما نفتح.') }}</div>
        @endif
        <div class="vis" style="margin-top:14px">
            <div class="info2">
                @foreach ($c['phones'] as $p)
                    <a class="row" href="tel:{{ preg_replace('/[^\d+]/', '', $p['number']) }}"><span class="ic2"><x-site-icon name="phone" weight="fill" /></span>
                        <span><small>{{ $p['label'] }}</small><b class="ltr">{{ $p['number'] }}</b></span></a>
                @endforeach
                @foreach ($c['whatsapp'] as $w)
                    <a class="row" href="{{ $w['link'] }}" target="_blank" rel="noopener"><span class="ic2" style="background:rgba(31,174,85,.16);color:#3fd17a"><x-site-icon name="whatsapp-logo" weight="fill" /></span>
                        <span><small>{{ t('store.whatsapp', 'واتساب') }}</small><b>{{ $w['label'] }}</b></span></a>
                @endforeach
                @if ($c['address'])
                    <a class="row" @if ($c['map_url']) href="{{ $c['map_url'] }}" target="_blank" rel="noopener" @endif><span class="ic2"><x-site-icon name="map-pin" weight="fill" /></span>
                        <span><small>{{ t('store.address', 'العنوان') }}</small><b>{{ $c['address'] }}</b></span></a>
                @endif
                @if ($box->opt('hours', true) && $hours['list'])
                    <div class="row"><span class="ic2"><x-site-icon name="clock" weight="fill" /></span>
                        <span><small>{{ t('store.hours', 'مواعيد العمل') }}</small>
                            <div class="hours-mini">@foreach ($hours['list'] as $day)<div class="{{ $day['today'] ? 'today' : '' }}"><span>{{ $day['day'] }}</span><span>{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span></div>@endforeach</div>
                            @if ($c['hours_note'])<small>{{ $c['hours_note'] }}</small>@endif
                        </span></div>
                @endif
            </div>
            @if ($box->opt('map', true) && ($c['map_embed'] || $c['map_url']))
                <div class="mapcard">
                    @if ($c['map_embed'])<iframe src="{{ $c['map_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}"></iframe>@endif
                    @if ($c['map_url'])<a class="btn b-red" href="{{ $c['map_url'] }}" target="_blank" rel="noopener"><x-site-icon name="map-pin" weight="fill" />{{ t('store.open_map', 'افتح في الخرائط') }}</a>@endif
                </div>
            @endif
        </div>
    </div>
</section>
