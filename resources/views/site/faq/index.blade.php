{{-- ❓ /faq (S-4) — بحث فوري في الصفحة + FAQPage --}}
@extends('layouts.site')

@section('title', t('faq.title', 'الأسئلة الشائعة'))
@section('description', t('faq.description', 'إجابات عن الزوايا والترصيص والكاوتش والجنوط والاستيراد والضمان — مركز الخضري.'))

@push('head')
    @php
        $all = $cats->flatMap->faqs->concat($loose);
        $ld = ['@' . 'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $all->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question,
            'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f->answer)]])->values()->all()];
    @endphp
    <script type="application/ld+json">{!! json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:860px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('faq.title', 'الأسئلة الشائعة') }}</span></nav>
            <h1 class="pt">{{ t('faq.title', 'الأسئلة الشائعة') }}</h1>
            <input class="faq-search" type="search" data-faq-search placeholder="{{ t('faq.search', 'دوّر في الأسئلة… (مثلاً: رعشة، ضمان، شحن)') }}" autocomplete="off">
            @if ($cats->count() > 1)
                <div class="chips faq-jump">@foreach ($cats as $c)<a href="#{{ $c->slug }}">{{ $c->name }}</a>@endforeach</div>
            @endif

            @foreach ($cats as $c)
                <div class="faq-cat" id="{{ $c->slug }}" data-faq-group>
                    <h2 class="svc-h">@if ($c->icon)<x-site-icon :name="$c->icon" weight="duotone" />@endif{{ $c->name }}</h2>
                    <div class="bk-faq">@foreach ($c->faqs as $f)@include('site.faq.item', ['f' => $f])@endforeach</div>
                </div>
            @endforeach
            @if ($loose->isNotEmpty())
                <div class="faq-cat" data-faq-group><div class="bk-faq">@foreach ($loose as $f)@include('site.faq.item', ['f' => $f])@endforeach</div></div>
            @endif
            <p class="note" data-faq-empty hidden>{{ t('faq.none', 'مفيش سؤال بالكلام ده — اسألنا على واتساب.') }}</p>

            @if ($wa = $site['contact']['whatsapp'][0]['link'] ?? null)
                <div class="ask-strip" style="margin-top:22px">
                    <div><b>{{ t('faq.ask', 'سؤالك مش موجود؟') }}</b><p class="note">{{ t('faq.ask_sub', 'ابعتهولنا وهنرد عليك.') }}</p></div>
                    <a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>
                </div>
            @endif
        </div>
    </section>
@endsection
