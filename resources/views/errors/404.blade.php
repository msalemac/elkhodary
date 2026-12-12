{{-- 404 بشكل النموذج (STEP 20): بحث + الأقسام + واتساب — بدل صفحة فاضية --}}
@extends('layouts.site')

@section('title', t('errors.404_title', 'الصفحة مش موجودة'))
@section('noindex', '1')

@php
    $cats = rescue(fn () => class_exists(\Modules\Catalog\Models\Category::class)
        ? \Modules\Catalog\Models\Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->get()
            ->map(fn ($c) => ['name' => $c->name, 'icon' => $c->icon, 'url' => \Modules\Catalog\Support\Storefront::categoryUrl($c)])->all()
        : [], [], false);
    $wa = $site['contact']['whatsapp'][0]['link'] ?? null;
@endphp

@section('content')
    <section class="band">
        <div class="wrap" style="max-width:860px;text-align:center">
            <p style="font-size:72px;font-weight:900;color:var(--red);margin:0;line-height:1">404</p>
            <h1 class="pt">{{ t('errors.404_title', 'الصفحة مش موجودة') }}</h1>
            <p class="lead">{{ t('errors.404_body', 'يمكن الرابط اتغيّر أو الصنف اتباع. دوّر تاني أو كلّمنا ونساعدك.') }}</p>
            @if (Route::has('store.search'))
                <form class="bigsearch" method="get" action="{{ route('store.search') }}" role="search" style="margin:18px auto">
                    <input type="search" name="q" required maxlength="80" placeholder="{{ t('store.search.placeholder', 'الكود (ST-0142) أو المقاس (205/55R16) أو الاسم') }}" aria-label="{{ t('store.search.title', 'بحث') }}">
                    <button class="btn b-red" type="submit"><x-site-icon name="magnifying-glass" />{{ t('store.search.go', 'ابحث') }}</button>
                </form>
            @endif
            <div class="ctas" style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
                <a class="btn b-line" href="{{ url('/') }}">{{ t('errors.back_home', 'الرجوع للرئيسية') }}</a>
                @if ($wa)<a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>@endif
            </div>
            @if ($cats)
                <div class="cats" style="margin-top:28px;text-align:start">
                    @foreach ($cats as $c)
                        <a class="cat" href="{{ $c['url'] }}"><span class="ic"><x-site-icon :name="$c['icon'] ?: 'squares-four'" /></span><h3>{{ $c['name'] }}</h3></a>
                    @endforeach
                </div>
            @endif
        </div>
    </section>
@endsection
