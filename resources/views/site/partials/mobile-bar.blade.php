{{--
    📱 شريط التنقّل تحت على الموبايل (STEP 21b — 01 §25.1): العناصر من المظهر ← القوائم ← "شريط الموبايل" (لحد 5).
    لو القائمة فاضية: الرئيسية · المعرض (أول قسم) · واتساب · اتصل · المزيد. "المزيد" بيفتح قايمة الهيدر والفوتر من تحت.
--}}
@php
    $c = $site['contact'];
    $here = url()->current();
    $bar = array_slice($menus['mobile'] ?? [], 0, 5);
    if (! $bar) {
        $bar[] = ['label' => t('mobile.home', 'الرئيسية'), 'url' => url('/'), 'icon' => 'house', 'new_tab' => false];
        if (Route::has('fitment')) {   // STEP 25 — 01 §13: الرئيسية · اختار لعربيتك · المعرض · واتساب · المزيد
            $bar[] = ['label' => t('mobile.fitment', 'لعربيتك'), 'url' => route('fitment'), 'icon' => 'steering-wheel', 'new_tab' => false];
        }
        $first = rescue(fn () => class_exists(\Modules\Catalog\Models\Category::class)
            ? \Modules\Catalog\Models\Category::query()->whereNull('parent_id')->where('is_visible', true)->orderBy('sort_order')->first() : null, null, false);
        if ($first) {
            $bar[] = ['label' => t('mobile.gallery', 'المعرض'), 'url' => Route::has('store.shop') ? route('store.shop') : \Modules\Catalog\Support\Storefront::categoryUrl($first), 'icon' => 'squares-four', 'new_tab' => false];
        }
        if ($c['whatsapp']) {
            $bar[] = ['label' => t('mobile.whatsapp', 'واتساب'), 'url' => \Modules\System\Support\Site::whatsapp(t('store.fab.message', 'السلام عليكم، عندي استفسار من الموقع')), 'icon' => 'whatsapp-logo', 'new_tab' => true, 'main' => true];
        }
        if ($c['phones'] && ! Route::has('fitment')) {
            $bar[] = ['label' => t('mobile.call', 'اتصل'), 'url' => 'tel:' . preg_replace('/[^\d+]/', '', $c['phones'][0]['number']), 'icon' => 'phone', 'new_tab' => false];
        }
        $bar[] = ['label' => t('mobile.more', 'المزيد'), 'url' => '#more', 'icon' => 'list', 'new_tab' => false, 'more' => true];
    }
@endphp
<nav class="mnav" aria-label="{{ t('mobile.bar', 'التنقّل') }}">
    @foreach ($bar as $b)
        @if (! empty($b['more']))
            <button type="button" data-open="moreSheet"><x-site-icon :name="$b['icon']" /><span>{{ $b['label'] }}</span></button>
        @else
            <a href="{{ $b['url'] }}" class="{{ ! empty($b['main']) ? 'main' : '' }} {{ rtrim($b['url'], '/') === rtrim($here, '/') ? 'on' : '' }}"
               @if (! empty($b['new_tab']) || str_contains($b['url'], 'wa.me')) target="_blank" rel="noopener" @endif>
                <x-site-icon :name="$b['icon'] ?: 'circle'" :weight="! empty($b['main']) ? 'fill' : null" /><span>{{ $b['label'] }}</span>
            </a>
        @endif
    @endforeach
</nav>

<div class="ov" id="moreSheet" hidden role="dialog" aria-modal="true" aria-label="{{ t('mobile.more', 'المزيد') }}">
    <div class="sheet">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <b>{{ t('mobile.more', 'المزيد') }}</b>
            <button class="x" type="button" data-close aria-label="{{ t('store.close', 'إغلاق') }}">×</button>
        </div>
        <div class="more-links">
            @foreach (array_merge($menus['header'] ?? [], $menus['footer'] ?? []) as $m)
                <a href="{{ $m['url'] }}" @if ($m['new_tab']) target="_blank" rel="noopener" @endif><x-site-icon :name="$m['icon'] ?: 'caret-left'" />{{ $m['label'] }}</a>
            @endforeach
            @if (Route::has('store.search'))
                <a href="{{ route('store.search') }}"><x-site-icon name="magnifying-glass" />{{ t('store.search.title', 'بحث') }}</a>
            @endif
        </div>
    </div>
</div>
