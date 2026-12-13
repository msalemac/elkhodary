{{-- 🧱 بلوك الخريطة والمواعيد (S-3) — من إعدادات التواصل --}}
@php
    $c = $site['contact'] ?? [];
    $showHours = ($d['hours'] ?? true) && ! empty($c['hours']['list'] ?? []);
    $showMap = ($d['map'] ?? true) && (($c['map_embed'] ?? null) || ($c['map_url'] ?? null));
@endphp
@if ($showHours || $showMap || filled($c['address'] ?? null))
    <div class="bk-map">
        <h3 class="bk-h3">{{ $d['title'] ?: t('blocks.visit', 'زورنا') }}</h3>
        <div class="bk-map-grid">
            <div>
                @if (filled($c['address'] ?? null))<p><x-site-icon name="map-pin" weight="fill" /> {{ $c['address'] }}</p>@endif
                @if ($showHours)
                    <div class="hours-mini">@foreach ($c['hours']['list'] as $day)<div class="{{ $day['today'] ? 'today' : '' }}"><span>{{ $day['day'] }}</span><span>{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span></div>@endforeach</div>
                    @if (filled($c['hours_note'] ?? null))<p class="note">{{ $c['hours_note'] }}</p>@endif
                @endif
            </div>
            @if ($showMap)
                <div class="mapcard">
                    @if ($c['map_embed'] ?? null)<iframe src="{{ $c['map_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}"></iframe>@endif
                    @if ($c['map_url'] ?? null)<a class="btn b-red" href="{{ $c['map_url'] }}" target="_blank" rel="noopener"><x-site-icon name="map-pin" weight="fill" />{{ t('store.open_map', 'افتح في الخرائط') }}</a>@endif
                </div>
            @endif
        </div>
    </div>
@endif
