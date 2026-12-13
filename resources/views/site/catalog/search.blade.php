{{-- 🔎 البحث (STEP 18) — الكود والمقاس بيروحوا على طول (SearchRouter) · هنا: الخانة + النتايج بالاسم --}}
@extends('layouts.site')

@section('title', $q ? t('store.search.results_for', 'نتايج: :q', ['q' => $q]) : t('store.search.title', 'بحث'))
@section('noindex', '1')

@section('content')
    <section class="band">
        <div class="wrap">
            <h1 class="pt">{{ t('store.search.title', 'بحث') }}</h1>
            <form class="bigsearch" method="get" action="{{ route('store.search') }}" role="search" style="margin:12px 0 8px">
                <input type="search" name="q" value="{{ $q }}" required maxlength="80" autofocus autocomplete="off"
                       data-suggest="{{ Route::has('store.search.suggest') ? route('store.search.suggest') : '' }}"
                       placeholder="{{ t('store.search.placeholder', 'الكود (ST-0142) أو المقاس (205/55R16) أو الاسم') }}" aria-label="{{ t('store.search.title', 'بحث') }}">
                <button class="btn b-red" type="submit"><x-site-icon name="magnifying-glass" />{{ t('store.search.go', 'ابحث') }}</button>
            </form>
            <p class="note">{{ t('store.search.tip', 'اكتب كود القطعة يفتحها على طول، أو مقاس الكاوتش، أو PCD الجنط (5x114.3).') }}</p>

            @if ($page)
                <div class="rbar" style="margin-top:18px"><b>{{ t('store.cat.count', ':n صنف', ['n' => $page->total()]) }}</b></div>
                <div class="grid">
                    @forelse ($cards as $card)
                        <x-store.card :card="$card" />
                    @empty
                        <div class="empty">
                            <b>{{ t('store.search.none', 'مفيش نتايج لـ ":q"', ['q' => $q]) }}</b>
                            <p class="note">{{ t('store.search.none_sub', 'ابعتلنا اللي بتدوّر عليه على واتساب، أو تصفّح الأقسام.') }}</p>
                            @if ($wa = \Modules\System\Support\Site::whatsapp(t('store.search.wa', 'السلام عليكم، بدوّر على: :q', ['q' => $q])))
                                <div><a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.notify.wa_btn', 'اطلبه على واتساب') }}</a></div>
                            @endif
                        </div>
                    @endforelse
                </div>
                @if ($page->hasPages())
                    <nav class="pager">
                        @if (! $page->onFirstPage())<a href="{{ $page->previousPageUrl() }}" rel="prev">›</a>@endif
                        <span class="on">{{ $page->currentPage() }}</span>
                        @if ($page->hasMorePages())<a href="{{ $page->nextPageUrl() }}" rel="next">‹</a>@endif
                    </nav>
                @endif
            @endif

            @if ($categories)
                <div class="head" style="margin-top:30px"><h2>{{ t('store.search.browse', 'أو تصفّح الأقسام') }}</h2></div>
                <div class="cats">
                    @foreach ($categories as $c)
                        <a class="cat" href="{{ $c['url'] }}"><span class="ic"><x-site-icon :name="$c['icon'] ?: 'squares-four'" /></span><h3>{{ $c['name'] }}</h3></a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
