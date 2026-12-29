{{-- FIX-105: الفلاتر (عمود على الكمبيوتر · درج من تحت على الموبايل والتابلت) + النتايج — صفحة القسم والمعرض --}}
@include('site.catalog.partials.size-bar')   {{-- FIX-128 --}}
<div class="cwrap">
    {{-- FIX-41: على الموبايل الفلاتر بتفتح من تحت بزرار ⚙️ (01 §7 · 02 §7) --}}
    <button type="button" class="ftoggle" data-filt-open>
        <x-site-icon name="sliders-horizontal" /> {{ t('store.cat.filters', 'الفلاتر') }}
        @if ($activeCount = count($selected) + ($conditionKey ? 1 : 0) + ($checked ? 1 : 0))<span class="fcount">{{ $activeCount }}</span>@endif
    </button>
    <aside class="filt" id="filtPanel">
        <div class="filt-head">
            <b>{{ t('store.cat.filters', 'الفلاتر') }}</b>
            <button type="button" class="x" data-filt-close aria-label="{{ t('store.close', 'إغلاق') }}">×</button>
        </div>
        <form id="filters" method="get" action="{{ $url }}" data-autosubmit>
            @if ($conditions->count() > 1 || $hasInspected)
                <div class="fsec">
                    <div class="flabel">{{ t('store.cat.condition', 'الحالة') }} <x-store.help key="site.filter.condition" /></div>
                    <div class="fchips">
                        @if ($conditions->count() > 1)
                            <a href="{{ request()->fullUrlWithQuery(['c' => null, 'page' => null]) }}" class="{{ $conditionKey === '' ? 'on' : '' }}">{{ t('store.cat.all', 'الكل') }}</a>
                            @foreach ($conditions as $c)
                                <a href="{{ request()->fullUrlWithQuery(['c' => $c->key, 'page' => null]) }}" class="{{ $conditionKey === $c->key ? 'on' : '' }}">{{ $c->name }}</a>
                            @endforeach
                        @endif
                    </div>
                    @if ($hasInspected)
                        <div class="fchips" style="margin-top:8px">
                            <a href="{{ request()->fullUrlWithQuery(['checked' => $checked ? null : 1, 'page' => null]) }}" class="chk {{ $checked ? 'on' : '' }}">
                                <x-site-icon name="clipboard-text" /> {{ t('store.cat.checked', 'بتقرير فحص') }}</a>
                            <x-store.help key="site.filter.checked" />
                        </div>
                    @endif
                </div>
            @endif
            @if ($conditionKey)<input type="hidden" name="c" value="{{ $conditionKey }}">@endif
            @if ($checked)<input type="hidden" name="checked" value="1">@endif
            @foreach (($keep ?? []) as $kk => $kv)<input type="hidden" name="{{ $kk }}" value="{{ $kv }}">@endforeach

            @php
                // FIX-130: اللي في أزرار "اختار مقاسك" ما يتكررش جنب — بس قيمته المختارة تفضل مع أي فلتر تاني
                $inBar = $sizeBar['keys'] ?? [];
                $filters = array_diff_key($filters, array_flip($inBar));
            @endphp
            @foreach ($inBar as $bk)
                @foreach (($selected[$bk] ?? []) as $bv)<input type="hidden" name="f[{{ $bk }}][]" value="{{ $bv }}">@endforeach
            @endforeach
            @php
                // الأساسية = اللي بتظهر في الكارت (المقاس) · الباقي تحت "فلاتر أكتر" (بيتفتح لوحده لو فيه حاجة مختارة منه)
                $main = collect($filters)->filter(fn ($f) => $f['attr']->show_in_card);
                if ($main->isEmpty()) {
                    $main = collect($filters)->take(3);
                }
                $more = collect($filters)->diffKeys($main);
                $moreOpen = $more->keys()->intersect(array_keys($selected))->isNotEmpty();
            @endphp
            @if ($main->isNotEmpty())
                <div class="fsec fgrid">
                    @foreach ($main as $key => $f)
                        @include('site.catalog.filter-select', ['key' => $key, 'f' => $f])
                    @endforeach
                </div>
            @endif
            @if ($more->isNotEmpty())
                <details class="fmore" @if ($moreOpen) open @endif>
                    <summary>{{ t('store.cat.more_filters', 'فلاتر أكتر') }} <small>({{ $more->count() }})</small></summary>
                    <div class="fgrid">
                        @foreach ($more as $key => $f)
                            @include('site.catalog.filter-select', ['key' => $key, 'f' => $f])
                        @endforeach
                    </div>
                </details>
            @endif

            <noscript><button class="btn b-red" type="submit">{{ t('store.cat.apply', 'طبّق') }}</button></noscript>
            @if ($filtered)
                <a class="fclear" href="{{ $url }}">× {{ t('store.cat.clear', 'مسح الفلاتر') }}</a>
            @endif
            {{-- FIX-105: زرار تحت في درج الموبايل/التابلت — بيقفل الدرج ويوريك النتايج --}}
            <div class="filt-foot">
                <button type="button" class="btn b-red" data-filt-close>{{ t('store.cat.show_n', 'اعرض :n صنف', ['n' => $page->total()]) }}</button>
                @if ($filtered)<a class="btn b-line" href="{{ $url }}">{{ t('store.cat.clear', 'مسح الفلاتر') }}</a>@endif
            </div>
        </form>
    </aside>

    <div>
        <div class="rbar">
            <b>{{ t('store.cat.count', ':n صنف', ['n' => $page->total()]) }}@if ($summary) <small class="note">— {{ $summary }}</small>@endif</b>
            <label for="cat-sort" style="display:flex;gap:8px;align-items:center;font-weight:700">{{ t('store.cat.sort', 'ترتيب') }} <x-store.help key="site.cat.sort" />
                <select id="cat-sort" name="sort" form="filters" data-autosubmit>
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

        @if (empty($noSeo) && \Modules\Catalog\Support\Storefront::hasHtml($category->seo_text) && ! $filtered && $page->onFirstPage())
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
