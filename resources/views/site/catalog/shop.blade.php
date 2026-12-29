{{-- 🏬 FIX-103: المعرض — كل المنتجات في صفحة واحدة (نفس شكل صفحة القسم .catpage) --}}
@extends('layouts.site')

@section('title', $cur ? t('store.shop.title', 'المعرض') . ' — ' . $cur->name : t('store.shop.title_all', 'المعرض — كل المنتجات'))
@section('description', t('store.shop.description', 'كل الجنوط والكاوتش والإكسسوارات المتاحة في مركز الخضري — الإسماعيلية، في صفحة واحدة.'))
@if ($cur || $page->currentPage() > 1 || $sort === 'old' || request()->hasAny(['c', 'checked']))@section('noindex', '1')@endif   {{-- القسم جوه المعرض = نسخة من صفحة القسم --}}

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

            @php($tiles = (bool) rescue(fn () => app(\Modules\System\Settings\StoreSettings::class)->shop_tiles, true, false))
            @if ($tops->count() > 1)
                {{-- FIX-106: الأقسام كأيقونات (زي أدوات المقاسات) — الأيقونة والصورة من الأقسام في اللوحة --}}
                <nav class="shop-cats {{ $tiles ? '' : 'no-ic' }}" aria-label="{{ t('store.shop.cats', 'الأقسام') }}">
                    <a href="{{ route('store.shop') }}" class="{{ $cur ? '' : 'on' }}" @unless ($cur) aria-current="page" @endunless>
                        <span class="sc-i"><x-site-icon name="squares-four" /></span><b>{{ t('store.shop.all', 'الكل') }}</b></a>
                    @foreach ($tops as $c)
                        <a href="{{ route('store.shop', ['cat' => $c->slug]) }}" class="{{ $cur?->id === $c->id ? 'on' : '' }}" @if ($cur?->id === $c->id) aria-current="page" @endif>
                            <span class="sc-i">@if ($c->image)<img src="{{ \Modules\Content\Support\Blocks::storageUrl($c->image) }}" alt="" loading="lazy">@else<x-site-icon :name="$c->icon ?: 'squares-four'" />@endif</span><b>{{ $c->name }}</b></a>
                    @endforeach
                </nav>
            @endif

            @if ($listing)
                @include('site.catalog.partials.listing')
            @else
                @php($active = ($conditionKey ? 1 : 0) + ($checked ? 1 : 0))
                <div class="cwrap">
                    <button type="button" class="ftoggle" data-filt-open>
                        <x-site-icon name="sliders-horizontal" /> {{ t('store.cat.filters', 'الفلاتر') }}
                        @if ($active)<span class="fcount">{{ $active }}</span>@endif
                    </button>
                    <aside class="filt" id="filtPanel">
                        <div class="filt-head">
                            <b>{{ t('store.cat.filters', 'الفلاتر') }}</b>
                            <button type="button" class="x" data-filt-close aria-label="{{ t('store.close', 'إغلاق') }}">×</button>
                        </div>
                        <form method="get" action="{{ route('store.shop') }}">
                            <div class="fsec">
                                <div class="flabel">{{ t('store.shop.cat_label', 'القسم') }}</div>
                                <div class="fchips">
                                    @foreach ($tops as $c)<a href="{{ route('store.shop', ['cat' => $c->slug]) }}">{{ $c->name }}</a>@endforeach
                                </div>
                                <p class="note" style="margin:6px 0 0;font-size:13px">{{ t('store.shop.pick', 'اختار قسم عشان تفلتر بالمقاس والمواصفات.') }}</p>
                            </div>
                            @if ($conditions->count() > 1)
                                <div class="fsec">
                                    <div class="flabel">{{ t('store.cat.condition', 'الحالة') }} <x-store.help key="site.filter.condition" /></div>
                                    <div class="fchips">
                                        <a href="{{ request()->fullUrlWithQuery(['c' => null, 'page' => null]) }}" class="{{ $conditionKey === '' ? 'on' : '' }}">{{ t('store.cat.all', 'الكل') }}</a>
                                        @foreach ($conditions as $cd)
                                            <a href="{{ request()->fullUrlWithQuery(['c' => $cd->key, 'page' => null]) }}" class="{{ $conditionKey === $cd->key ? 'on' : '' }}">{{ $cd->name }}</a>
                                        @endforeach
                                    </div>
                                </div>
                            @endif
                            @if ($hasInspected)
                                <div class="fsec"><div class="fchips">
                                    <a href="{{ request()->fullUrlWithQuery(['checked' => $checked ? null : 1, 'page' => null]) }}" class="chk {{ $checked ? 'on' : '' }}"><x-site-icon name="clipboard-text" /> {{ t('store.cat.checked', 'بتقرير فحص') }}</a>
                                    <x-store.help key="site.filter.checked" />
                                </div></div>
                            @endif
                            @if ($active)<a class="fclear" href="{{ route('store.shop') }}">× {{ t('store.cat.clear', 'مسح الفلاتر') }}</a>@endif
                            <div class="filt-foot">
                                <button type="button" class="btn b-red" data-filt-close>{{ t('store.cat.show_n', 'اعرض :n صنف', ['n' => $page->total()]) }}</button>
                                @if ($active)<a class="btn b-line" href="{{ route('store.shop') }}">{{ t('store.cat.clear', 'مسح الفلاتر') }}</a>@endif
                            </div>
                        </form>
                    </aside>
                    <div>
                <div class="rbar">
                    <b>{{ t('store.cat.count', ':n صنف', ['n' => $page->total()]) }}</b>
                    <span class="shop-sort">
                        <a href="{{ request()->fullUrlWithQuery(['sort' => null, 'page' => null]) }}" class="{{ $sort === 'new' ? 'on' : '' }}">{{ t('store.sort.newest', 'الأحدث') }}</a>
                        <a href="{{ request()->fullUrlWithQuery(['sort' => 'old', 'page' => null]) }}" class="{{ $sort === 'old' ? 'on' : '' }}" rel="nofollow">{{ t('store.sort.oldest', 'الأقدم') }}</a>
                    </span>
                </div>
                <div class="grid">
                    @forelse ($cards as $card)
                        <x-store.card :card="$card" />
                    @empty
                        <div class="empty"><b>{{ t('store.shop.none', 'مفيش أصناف معروضة هنا دلوقتي') }}</b></div>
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
                </div>
            @endif
        </div>
    </section>
@endsection
