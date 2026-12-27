{{-- 🏷️ العروض والخصومات (O-1) — /offers --}}
@extends('layouts.site')

@section('title', t('offer.title', 'العروض والخصومات'))
@section('description', t('offer.meta', 'عروض وخصومات مركز الخضري على الكاوتش والجنوط والإكسسوارات — لفترة محدودة.'))

@section('content')
    <section class="band">
        <div class="wrap">
            <div class="head"><div>
                <h1 class="pt">{{ t('offer.title', 'العروض والخصومات') }}</h1>
                <p class="lead">{{ t('offer.lead', 'العروض لفترة محدودة — اسألنا على المتاح قبل ما العرض يخلص.') }}</p>
            </div></div>

            @if ($offers->isEmpty())
                <div class="box"><p style="margin:0">{{ t('offer.none', 'مفيش عروض دلوقتي — تابعنا عشان تعرف أول ما ينزل عرض جديد.') }}</p></div>
            @else
                <div class="offers-list">
                    @foreach ($offers as $x)
                        @php($o = $x['offer'])
                        <article class="offer-card" style="--oc:{{ $o->badge_color ?: '#E31E24' }}">
                            <div class="offer-head">
                                <div>
                                    <h2>{{ $o->title }}</h2>
                                    @if ($o->description)<p>{{ $o->description }}</p>@endif
                                    <div class="offer-ends">
                                        @if ($o->ends_at){{ t('offer.until', 'العرض لحد :date', ['date' => $o->ends_at->format('Y-m-d')]) }}@else{{ t('offer.open', 'لفترة محدودة') }}@endif
                                    </div>
                                </div>
                                <div class="offer-val">{{ $o->label() }}</div>
                            </div>
                            @if ($o->image_url)<img class="offer-img" src="{{ $o->image_url }}" @imgsize($o->image_url) alt="{{ $o->title }}" loading="lazy">@endif
                            @if ($x['cards'])
                                <div class="offer-body"><div class="grid">
                                    @foreach ($x['cards'] as $card)<x-store.card :card="$card" />@endforeach
                                </div></div>
                            @endif
                        </article>
                    @endforeach
                </div>
            @endif

            @if ($wa)
                <div style="margin-top:20px"><a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('offer.ask', 'اسأل عن العروض') }}</a></div>
            @endif
        </div>
    </section>
@endsection
