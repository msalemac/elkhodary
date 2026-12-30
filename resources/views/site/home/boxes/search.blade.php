{{-- البحث (النموذج): بالمقاس (كاوتش) · جنوط · بالعربية — النتيجة = صفحة القسم بالفلاتر (?f[…]) · العربية ← واتساب لحد "اختار لعربيتك" --}}
@php
    $opts = fn (array $list, string $ph) => '<option value="">' . e($ph) . '</option>' . collect($list)->map(fn ($v) => '<option>' . e($v) . '</option>')->implode('');
    $pick = t('store.search.pick', 'اختار');
@endphp
<div class="{{ $inline ? '' : 'wrap' }}">
    <div class="search {{ $inline ? 'flat' : '' }}" data-tabs>
        <div class="stabs" role="tablist">
            @isset($d['tabs']['tires'])<button type="button" role="tab" data-tab="size">{{ t('store.search.by_size', 'كاوتش بالمقاس') }}</button>@endisset
            @isset($d['tabs']['rims'])<button type="button" role="tab" data-tab="rims">{{ t('store.search.rims', 'جنوط') }}</button>@endisset
            @if ($d['car'])<button type="button" role="tab" data-tab="car">{{ t('store.search.by_car', 'بالعربية') }}</button>@endif
        </div>

        @isset($d['tabs']['tires'])
            <form class="sform" data-panel="size" method="get" action="{{ $d['tabs']['tires'] }}">
                <label>{{ t('store.search.width', 'العرض') }}<select name="f[tire_width]" required>{!! $opts($d['width'], $pick) !!}</select></label>
                <label>{{ t('store.search.ratio', 'الارتفاع') }}<select name="f[tire_ratio]">{!! $opts($d['ratio'], $pick) !!}</select></label>
                <label>{{ t('store.search.diameter', 'قطر الجنط') }}<select name="f[tire_diameter]">{!! $opts($d['diameter'], $pick) !!}</select></label>
                <span></span>
                <button class="btn b-red" type="submit">{{ t('store.search.go', 'ابحث') }}</button>
                @if (Route::has('fitment.read') && ! \Modules\Catalog\Support\Fitment\Widget::toolsLocked())
                    <a class="search-tip" href="{{ route('fitment.read') }}" style="grid-column:1/-1;font-size:14px;font-weight:700;color:var(--red-t)">{{ t('store.search.dont_know', 'مش عارف مقاسك؟ اقرا كاوتشك ←') }}</a>
                @endif
            </form>
        @endisset

        @isset($d['tabs']['rims'])
            <form class="sform" data-panel="rims" method="get" action="{{ $d['tabs']['rims'] }}" hidden>
                <label>{{ t('store.search.rim', 'مقاس الجنط') }}<select name="f[rim_diameter]">{!! $opts($d['rim'], $pick) !!}</select></label>
                <label>PCD<select name="f[pcd]">{!! $opts($d['pcd'], t('store.search.any', 'أي')) !!}</select></label>
                <span></span><span></span>
                <button class="btn b-red" type="submit">{{ t('store.search.go', 'ابحث') }}</button>
            </form>
        @endisset

        @if ($d['car'])
            <form class="sform" data-panel="car" data-wa="{{ $d['wa'] }}" hidden
                  data-template="{{ t('store.search.car_msg', 'السلام عليكم، عربيتي {make} {model} موديل {year} — محتاج {need}، إيه المتاح؟') }}">
                <label>{{ t('store.search.make', 'الماركة') }}<input name="make" required placeholder="{{ t('store.search.make_ph', 'هيونداي') }}"></label>
                <label>{{ t('store.search.model', 'الموديل') }}<input name="model" required placeholder="{{ t('store.search.model_ph', 'إلنترا') }}"></label>
                <label>{{ t('store.search.year', 'السنة') }}<input name="year" inputmode="numeric" maxlength="4" placeholder="2020"></label>
                <label>{{ t('store.search.need', 'محتاج') }}<select name="need"><option>{{ t('store.search.need_tires', 'كاوتش') }}</option><option>{{ t('store.search.need_rims', 'جنوط') }}</option></select></label>
                <button class="btn b-red" type="submit"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.search.ask', 'اسأل') }}</button>
            </form>
        @endif
    </div>
</div>
