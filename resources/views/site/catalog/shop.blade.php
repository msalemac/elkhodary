{{-- 🏬 FIX-103: المعرض — كل المنتجات في صفحة واحدة (نفس شكل صفحة القسم .catpage) --}}
@extends('layouts.site')

@section('title', $cur ? t('store.shop.title', 'المعرض') . ' — ' . $cur->name : t('store.shop.title_all', 'المعرض — كل المنتجات'))
@section('description', t('store.shop.description', 'كل الجنوط والكاوتش والإكسسوارات المتاحة في مركز الخضري — الإسماعيلية، في صفحة واحدة.'))
@if ($page->currentPage() > 1 || $sort === 'old')@section('noindex', '1')@endif

@section('content')
    <section class="band catpage">
        <div class="wrap">
            <nav class="crumbs" aria-label="{{ t('store.crumbs', 'مسار') }}"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('store.shop.title', 'المعرض') }}</span></nav>
            <div class="head">
                <div>
                    <h1 class="pt">{{ t('store.shop.title_all', 'المعرض — كل المنتجات') }}</h1>
                    <p class="lead">{{ t('store.shop.lead', 'كل اللي عندنا دلوقتي — اختار قسم أو اتفرج على الكل.') }}</p>
                </div>
            </div>

            @if ($tops->count() > 1)
                <nav class="subtabs" aria-label="{{ t('store.shop.cats', 'الأقسام') }}">
                    <a href="{{ route('store.shop') }}" class="{{ $cur ? '' : 'on' }}">{{ t('store.shop.all', 'الكل') }}</a>
                    @foreach ($tops as $c)
                        <a href="{{ route('store.shop', ['c' => $c->slug]) }}" class="{{ $cur?->id === $c->id ? 'on' : '' }}">{{ $c->name }}</a>
                    @endforeach
                </nav>
            @endif

            <div class="rbar" style="margin-top:14px">
                <b>{{ t('store.cat.count', ':n صنف', ['n' => $page->total()]) }}</b>
                <span class="shop-sort">
                    <a href="{{ route('store.shop', array_filter(['c' => $cur?->slug])) }}" class="{{ $sort === 'new' ? 'on' : '' }}">{{ t('store.sort.newest', 'الأحدث') }}</a>
                    <a href="{{ route('store.shop', array_filter(['c' => $cur?->slug, 'sort' => 'old'])) }}" class="{{ $sort === 'old' ? 'on' : '' }}" rel="nofollow">{{ t('store.sort.oldest', 'الأقدم') }}</a>
                </span>
            </div>

            <div class="grid">
                @forelse ($cards as $card)
                    <x-store.card :card="$card" />
                @empty
                    <div class="empty">
                        <b>{{ t('store.shop.none', 'مفيش أصناف معروضة هنا دلوقتي') }}</b>
                        @if ($wa = \Modules\System\Support\Site::whatsapp(t('store.shop.wa', 'السلام عليكم، بدوّر على حاجة مش لاقيها في الموقع')))
                            <div><a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.notify.wa_btn', 'اطلبه على واتساب') }}</a></div>
                        @endif
                    </div>
                @endforelse
            </div>

            @if ($page->hasPages())
                <nav class="pager" aria-label="{{ t('store.pages', 'الصفحات') }}">
                    @if (! $page->onFirstPage())<a href="{{ $page->previousPageUrl() }}" rel="prev" aria-label="{{ t('store.prev', 'السابق') }}">›</a>@endif
                    <span class="on">{{ $page->currentPage() }}</span>
                    @if ($page->hasMorePages())<a href="{{ $page->nextPageUrl() }}" rel="next" aria-label="{{ t('store.next', 'التالي') }}">‹</a>@endif
                </nav>
            @endif
        </div>
    </section>
@endsection
