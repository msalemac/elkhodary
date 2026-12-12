{{-- 📄 صفحة ثابتة (من، الضمان، الخصوصية، الشروط، الشحن…) — بشكل النموذج (STEP 19) --}}
@extends('layouts.site')

@section('title', $page->meta_title ?: $page->title)
@section('description', $page->meta_description ?: '')

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:820px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ $page->title }}</span></nav>
            <h1 class="pt">{{ $page->title }}</h1>
            <article class="box page-content" style="margin-top:14px">
                {!! $page->safeContent() !!}
            </article>
            @if ($wa = $site['contact']['whatsapp'][0]['link'] ?? null)
                <div class="ask-strip" style="margin-top:18px">
                    <div><b>{{ t('page.ask', 'عندك سؤال؟') }}</b><p class="note">{{ t('page.ask_sub', 'كلّمنا على واتساب وهنرد عليك.') }}</p></div>
                    <a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>
                </div>
            @endif
        </div>
    </section>
@endsection
