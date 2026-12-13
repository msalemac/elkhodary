{{--
    🗂️ صفحة القسم (STEP 16) — نفس النموذج: مسار · عنوان ووصف · تابات فرعية · فلاتر (يمين) · عدد وترتيب · كروت · صفحات · "مش لاقي؟"
    البيانات من Modules\Catalog\Support\CategoryListing::build — الفلاتر بتتبعت GET (?f[…]) وبتتطبق لوحدها عند التغيير.
--}}
@extends('layouts.site')

@section('title', $category->meta_title ?: $category->name)
@section('description', $category->meta_description ?: ($category->description ?: t('store.cat.meta', ':name — اسأل على المتاح بالكود والصور على واتساب.', ['name' => $category->name])))
{{-- السيو (STEP 20): نسخ القسم بالفلاتر/الترتيب ما بتتأرشفش · مسار لجوجل --}}
@if (($filtered || request()->has('sort')) && ($site['seo']->noindex_filtered ?? true))
    @section('noindex', '1')
@endif
@if ($image = $category->image ? \Illuminate\Support\Facades\Storage::disk('public')->url($category->image) : null)
    @section('og_image', $image)
@endif
@include('site.partials.breadcrumb-schema', ['crumbs' => $crumbs, 'current' => $url])

@section('content')
    <section class="band">
        <div class="wrap">
            <nav class="crumbs" aria-label="{{ t('store.crumbs', 'مسار') }}">
                @foreach ($crumbs as [$label, $href])
                    @if ($href)<a href="{{ $href }}">{{ $label }}</a><span>›</span>@else<span>{{ $label }}</span>@endif
                @endforeach
            </nav>

            <div class="head">
                <div>
                    <h1 class="pt">{{ $category->name }}</h1>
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

            <div class="cwrap">
                <aside class="filt">
                    <form id="filters" method="get" action="{{ $url }}" data-autosubmit>
                        @if ($conditions->count() > 1)
                            <div>
                                <b>{{ t('store.cat.condition', 'الحالة') }}</b>
                                <div class="fchips" style="margin-top:8px">
                                    <a href="{{ request()->fullUrlWithQuery(['c' => null, 'page' => null]) }}" class="{{ $conditionKey === '' ? 'on' : '' }}">{{ t('store.cat.all', 'الكل') }}</a>
                                    @foreach ($conditions as $c)
                                        <a href="{{ request()->fullUrlWithQuery(['c' => $c->key, 'page' => null]) }}" class="{{ $conditionKey === $c->key ? 'on' : '' }}">{{ $c->name }}</a>
                                    @endforeach
                                </div>
                                @if ($conditionKey)<input type="hidden" name="c" value="{{ $conditionKey }}">@endif
                            </div>
                        @elseif ($conditionKey)
                            <input type="hidden" name="c" value="{{ $conditionKey }}">
                        @endif

                        @if ($hasInspected)
                            <div class="fchips">
                                <a href="{{ request()->fullUrlWithQuery(['checked' => $checked ? null : 1, 'page' => null]) }}" class="{{ $checked ? 'on' : '' }}">
                                    <x-site-icon name="clipboard-text" /> {{ t('store.cat.checked', 'بتقرير فحص') }}</a>
                            </div>
                        @endif
                        @if ($checked)<input type="hidden" name="checked" value="1">@endif

                        @foreach ($filters as $key => $f)
                            <label>{{ $f['label'] }}
                                <select name="f[{{ $key }}]">
                                    <option value="">{{ t('store.cat.any', 'الكل') }}</option>
                                    @foreach ($f['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected(($selected[$key] ?? null) === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </label>
                        @endforeach

                        <noscript><button class="btn b-red" type="submit">{{ t('store.cat.apply', 'طبّق') }}</button></noscript>
                        @if ($filtered)
                            <a class="btn b-soft" href="{{ $url }}" style="min-height:40px;font-size:14px">{{ t('store.cat.clear', 'مسح الفلاتر') }}</a>
                        @endif
                    </form>
                </aside>

                <div>
                    <div class="rbar">
                        <b>{{ t('store.cat.count', ':n صنف', ['n' => $page->total()]) }}@if ($summary) <small class="note">— {{ $summary }}</small>@endif</b>
                        <label style="display:flex;gap:8px;align-items:center;font-weight:700">{{ t('store.cat.sort', 'ترتيب') }}
                            <select name="sort" form="filters" data-autosubmit>
                                <option value="new" @selected($sort === 'new')>{{ t('store.cat.sort_new', 'الأحدث') }}</option>
                                @if ($canSortSize)<option value="size" @selected($sort === 'size')>{{ t('store.cat.sort_size', 'المقاس') }}</option>@endif
                                <option value="old" @selected($sort === 'old')>{{ t('store.cat.sort_old', 'الأقدم') }}</option>
                            </select>
                        </label>
                    </div>

                    <div class="grid">
                        @forelse ($cards as $card)
                            <x-store.card :card="$card" />
                            @if ($loop->iteration === 6 && ! $loop->last)@include('site.partials.ad', ['slot' => 'category'])@endif   {{-- H-2 --}}
                        @empty
                            @include('site.catalog.notify', ['title' => t('store.cat.empty', 'مفيش حاجة متاحة دلوقتي بالمواصفات دي') . ($summary ? ': ' . $summary : '')])
                        @endforelse
                    </div>

                    @if ($page->hasPages())
                        <nav class="pager" aria-label="{{ t('store.pages', 'الصفحات') }}">
                            @if (! $page->onFirstPage())<a href="{{ $page->previousPageUrl() }}" rel="prev" aria-label="{{ t('store.prev', 'السابق') }}">›</a>@endif
                            @foreach ($page->getUrlRange(max(1, $page->currentPage() - 2), min($page->lastPage(), $page->currentPage() + 2)) as $n => $link)
                                @if ($n === $page->currentPage())<span class="on" aria-current="page">{{ $n }}</span>@else<a href="{{ $link }}">{{ $n }}</a>@endif
                            @endforeach
                            @if ($page->hasMorePages())<a href="{{ $page->nextPageUrl() }}" rel="next" aria-label="{{ t('store.next', 'التالي') }}">‹</a>@endif
                        </nav>
                    @endif

                    @if ($category->seo_text && ! $filtered && $page->onFirstPage())
                        <div class="box page-content" style="margin-top:24px">{!! \Modules\Catalog\Support\Storefront::safeHtml($category->seo_text) !!}</div>
                    @endif

                    {{-- S-4: أسئلة مرتبطة بالقسم --}}
                    @include('site.faq.related', ['category' => $category->id])

                    @if ($cards)
                        <div class="ask-strip">
                            <div><b>{{ t('store.cat.missing', 'مش لاقي اللي عايزه؟') }}</b><p class="note">{{ t('store.cat.missing_sub', 'سيب طلبك ونبلّغك أول ما يوصل.') }}</p></div>
                            <button class="btn b-line" type="button" onclick="this.closest('.ask-strip').nextElementSibling.hidden=false;this.closest('.ask-strip').remove()">{{ t('store.cat.leave', 'سيب طلبك') }}</button>
                        </div>
                        <div hidden>@include('site.catalog.notify', ['title' => t('store.cat.leave', 'سيب طلبك')])</div>
                    @endif
                </div>
            </div>
        </div>
    </section>
@endsection
