{{--
    🗂️ صفحة القسم (STEP 16) — نفس النموذج: مسار · عنوان ووصف · تابات فرعية · فلاتر (يمين) · عدد وترتيب · كروت · صفحات · "مش لاقي؟"
    البيانات من Modules\Catalog\Support\CategoryListing::build — الفلاتر بتتبعت GET (?f[…]) وبتتطبق لوحدها عند التغيير.
--}}
@extends('layouts.site')

@php
    $seoVars = ['name' => $category->name, 'parent' => $category->parent?->name, 'description' => $category->description, 'count' => isset($page) && method_exists($page, 'total') ? $page->total() . ' صنف' : null];
@endphp
@section('title', $category->meta_title ?: (\Modules\System\Support\SeoTpl::get('category', 'title', $seoVars) ?: $category->name))   {{-- SEO-1: الخاص بالقسم ← القالب ← الاسم --}}
@section('description', $category->meta_description ?: (\Modules\System\Support\SeoTpl::get('category', 'description', $seoVars) ?: ($category->description ?: t('store.cat.meta', ':name — اسأل على المتاح بالكود والصور على واتساب.', ['name' => $category->name]))))
{{-- السيو (STEP 20): نسخ القسم بالفلاتر/الترتيب ما بتتأرشفش · مسار لجوجل --}}
@if (($filtered || request()->has('sort')) && ($site['seo']->noindex_filtered ?? true))
    @section('noindex', '1')
@endif
@if ($image = $category->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) : null)
    @section('og_image', $image)
@endif
@include('site.partials.breadcrumb-schema', ['crumbs' => $crumbs, 'current' => $url])

@section('fw_place', 'categories')   {{-- FIX-69: صندوق اختار لعربيتك (لو مفعّل للمكان ده) --}}
@section('content')
    <section class="band catpage">{{-- FIX-100: شكل صفحة القسم الجديد (store.css ← .catpage) --}}
        <div class="wrap">
            <nav class="crumbs" aria-label="{{ t('store.crumbs', 'مسار') }}">
                @foreach ($crumbs as [$label, $href])
                    @if ($href)<a href="{{ $href }}">{{ $label }}</a><span>›</span>@else<span>{{ $label }}</span>@endif
                @endforeach
            </nav>

            <div class="head">
                <div>
                    <h1 class="pt">{{ $category->name }} @include('site.partials.pm-lock-button')</h1>
                    @if ($category->description)<p class="lead">{{ $category->description }}</p>@endif
                </div>
            </div>

            @if ($tabs)
                <nav class="subtabs" aria-label="{{ t('store.cat.subs', 'الأقسام الفرعية') }}">
                    @foreach ($tabs as $tab)
                        <a href="{{ $tab['url'] }}" class="{{ $tab['on'] ? 'on' : '' }}" @if ($tab['on']) aria-current="page" @endif>{{ $tab['label'] }}</a>
                    @endforeach
                </nav>
            @endif
            @if (\Modules\Catalog\Support\Fitment\Widget::line('categories'))
                @include('site.fitment.line')
            @endif

            @include('site.catalog.partials.listing')   {{-- FIX-105: الفلاتر والنتايج — نفس الجزء بيستخدمه المعرض (/shop) --}}
        </div>
    </section>
@endsection
