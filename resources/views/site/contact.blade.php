{{--
    📍 تواصل معنا (STEP 19) — /contact: الأرقام والواتساب والعنوان والمواعيد والخريطة (من الإعدادات ← التواصل) + فورم رسالة (بتروح الاستفسارات).
--}}
@extends('layouts.site')

@section('title', t('contact.title', 'تواصل معنا'))
@section('description', t('contact.meta', 'أرقام وعنوان ومواعيد مركز الخضري بالإسماعيلية — اتصل أو ابعت واتساب أو سيب رسالة.'))

@php
    $c = $site['contact'];
    $hours = $c['hours'];
@endphp

@section('content')
    <section class="band visit contactpage">{{-- FIX-103 --}}
        <div class="wrap">
            <div class="head"><div>
                <h1 class="pt" style="color:#fff">{{ t('contact.title', 'تواصل معنا') }}</h1>
                <p class="lead" style="color:#a1a1aa">{{ t('contact.lead', 'الأسعار والشحن بالتواصل، لأنها بتتغير حسب الصنف والمحافظة.') }}</p>
            </div></div>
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
                    @if ($hours['list'])
                        <div class="row"><span class="ic2"><x-site-icon name="clock" weight="fill" /></span>
                            <span><small>{{ t('store.hours', 'مواعيد العمل') }}</small>
                                <div class="hours-mini">@foreach ($hours['list'] as $day)<div class="{{ $day['today'] ? 'today' : '' }}"><span>{{ $day['day'] }}</span><span>{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span></div>@endforeach</div>
                                @if ($c['hours_note'])<small>{{ $c['hours_note'] }}</small>@endif
                            </span></div>
                    @endif
                    @if ($site['social'])
                        <div class="row" style="gap:8px;flex-wrap:wrap">
                            @foreach ($site['social'] as $l)
                                <a href="{{ $l['url'] }}" target="_blank" rel="noopener" class="ic2" title="{{ $l['name'] }}" aria-label="{{ $l['name'] }}"><x-site-icon :name="$l['icon']" weight="fill" /></a>
                            @endforeach
                        </div>
                    @endif
                </div>
                @if ($c['map_embed'] || $c['map_url'])
                    <div class="mapcard">
                        @if ($c['map_embed'])<iframe src="{{ $c['map_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="{{ t('home.map', 'موقعنا على الخريطة') }}"></iframe>@endif
                        @if ($c['map_url'])<a class="btn b-red" href="{{ $c['map_url'] }}" target="_blank" rel="noopener"><x-site-icon name="map-pin" weight="fill" />{{ t('store.open_map', 'افتح في الخرائط') }}</a>@endif
                    </div>
                @endif
            </div>
        </div>
    </section>

    @if (Route::has('store.inquiry'))
        <section class="band">
            <div class="wrap" style="max-width:760px">
                <div class="head"><div>
                    <h2>{{ t('contact.form_title', 'ابعتلنا رسالة') }}</h2>
                    <p class="lead">{{ t('contact.form_lead', 'اكتب سؤالك أو المقاس اللي بتدوّر عليه، وهنكلّمك في أقرب وقت.') }}</p>
                </div></div>
                <form class="form box" method="post" action="{{ route('store.inquiry') }}" data-ajax style="border-top:0">
                    @csrf
                    <input type="hidden" name="source" value="contact">
                    <input type="text" name="website" tabindex="-1" autocomplete="off" hidden>
                    <div class="two2">
                        <label>{{ t('store.form.name', 'الاسم') }}<input name="name" required maxlength="80" autocomplete="name"></label>
                        <label>{{ t('store.form.phone', 'الموبايل') }}<input name="phone" required inputmode="tel" maxlength="20" autocomplete="tel" dir="ltr"></label>
                    </div>
                    <div class="two2">
                        <label>{{ t('store.form.governorate', 'المحافظة') }}<select name="governorate">@foreach (\Modules\Catalog\Support\Egypt::GOVERNORATES as $g)<option>{{ $g }}</option>@endforeach</select></label>
                        <label>{{ t('contact.subject', 'بخصوص') }}<input name="subject" maxlength="200" placeholder="{{ t('contact.subject_ph', 'كاوتش 205/55R16 مثلًا') }}"></label>
                    </div>
                    <label>{{ t('contact.message', 'الرسالة') }}<textarea name="message" rows="4" maxlength="1000"></textarea></label>
                    <button class="btn b-red" type="submit">{{ t('contact.send', 'ابعت') }}</button>
                    <div class="ok" hidden></div>
                    <div class="err" hidden></div>
                </form>
            </div>
        </section>
    @endif
@endsection
