{{-- 📄 صفحة ثابتة (من، الضمان، الخصوصية، الشروط، الشحن…) — بشكل النموذج (STEP 19) --}}
@extends('layouts.site')

@section('title', $page->meta_title ?: (\Modules\System\Support\SeoTpl::get('page', 'title', ['title' => $page->title]) ?: $page->title))   {{-- SEO-1 --}}
@section('description', $page->meta_description ?: \Modules\System\Support\SeoTpl::get('page', 'description', ['title' => $page->title]))

@if ($page->locked())
    @section('noindex', '1')   {{-- F-83: صفحة خاصة --}}
@endif

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:820px">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ $page->title }}</span></nav>
            <h1 class="pt">{{ $page->title }}</h1>
            @if (filled(strip_tags((string) $page->content)))
                <article class="box page-content" style="margin-top:14px">
                    {!! $page->safeContent() !!}
                </article>
            @endif
            {{-- S-2: البلوكات --}}
            @if ($page->blocks)
                <div style="margin-top:14px">{{ \Modules\Content\Support\Blocks::render($page->blocks, ['title' => $page->title]) }}</div>
                @if ($faqs = \Modules\Content\Support\Blocks::faqs($page->blocks))
                    @push('head')<script type="application/ld+json">{!! json_encode(['@' . 'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => array_map(fn ($f) => ['@type' => 'Question', 'name' => $f['q'], 'acceptedAnswer' => ['@type' => 'Answer', 'text' => $f['a']]], $faqs)], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>@endpush
                @endif
            @endif
            @if ($wa = $site['contact']['whatsapp'][0]['link'] ?? null)
                <div class="ask-strip" style="margin-top:18px">
                    <div><b>{{ t('page.ask', 'عندك سؤال؟') }}</b><p class="note">{{ t('page.ask_sub', 'كلّمنا على واتساب وهنرد عليك.') }}</p></div>
                    <a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>
                </div>
            @endif
        </div>
    </section>
@endsection
