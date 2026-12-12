{{--
    🛞 بوكس "اختار لعربيتك" (STEP 25 — 01 §9.1، 02 §4.1): بالعربية · بمقاس الكاوتش · بمقاس الجنط
    بيتعرض في: /fitment · الرئيسية (بوكس fitment) — محتاج $makes ، واختياري: $tabs · $title · $preset (['make','model','year','car'])
    القوايم المتتابعة من /fitment/api (store.js: [data-fit-box]). "ورّيني المناسب" مقفول لحد ما السنة تتختار.
--}}
@php
    $tabs = $tabs ?? ['car', 'tire', 'rim'];
    $pcds = rescue(fn () => \Illuminate\Support\Facades\DB::table('attribute_options')->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
        ->where('attributes.key', 'pcd')->orderBy('attribute_options.sort_order')->pluck('attribute_options.value')->all(), [], false);
@endphp
<div class="fitbox" data-fit-box data-api="{{ url('fitment/api') }}" data-result="{{ url('fitment') }}">
    <div class="fitbox-head">
        <h2><x-site-icon name="steering-wheel" weight="fill" /> {{ $title ?? t('fit.box.title', 'اختار لعربيتك') }} <x-store.help key="fit.box" /></h2>
        <ol class="fit-steps mini">
            <li><span>1</span>{{ t('fit.box.s1', 'اختار عربيتك') }}</li>
            <li><span>2</span>{{ t('fit.box.s2', 'ورّيني المناسب') }}</li>
            <li><span>3</span>{{ t('fit.box.s3', 'استفسر') }}</li>
        </ol>
    </div>
    <div data-tabs>
        <div class="stabs" role="tablist">
            @if (in_array('car', $tabs, true))<button type="button" role="tab" data-tab="car">{{ t('fit.box.by_car', 'بالعربية') }}</button>@endif
            @if (in_array('tire', $tabs, true))<button type="button" role="tab" data-tab="tire">{{ t('fit.box.by_tire', 'بمقاس الكاوتش') }}</button>@endif
            @if (in_array('rim', $tabs, true))<button type="button" role="tab" data-tab="rim">{{ t('fit.box.by_rim', 'بمقاس الجنط') }}</button>@endif
        </div>

        @if (in_array('car', $tabs, true))
            <form class="sform fit-car" data-panel="car" data-fit-car data-unsure="{{ t('fit.unsure', 'مش متأكد') }}">
                <label>{{ t('fit.make', 'الماركة') }} <x-store.help key="fit.make" />
                    <select name="make" required>
                        <option value="">{{ t('fit.pick', 'اختار') }}</option>
                        @php($pop = collect($makes)->where('popular', true))
                        @if ($pop->isNotEmpty())
                            <optgroup label="{{ t('fit.popular', 'الأشهر في مصر') }}">@foreach ($pop as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach</optgroup>
                            <optgroup label="{{ t('fit.all_makes', 'كل الماركات') }}">@foreach (collect($makes)->where('popular', false) as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach</optgroup>
                        @else
                            @foreach ($makes as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach
                        @endif
                    </select></label>
                <label>{{ t('fit.model', 'الموديل') }} <x-store.help key="fit.model" /><select name="model" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
                <label>{{ t('fit.year', 'السنة') }} <x-store.help key="fit.year" /><select name="year" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
                <label class="fit-trim" hidden>{{ t('fit.trim', 'الفئة') }} <x-store.help key="fit.trim" /><select name="car" disabled></select></label>
                <button class="btn b-red" type="submit" disabled>{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif

        @if (in_array('tire', $tabs, true))
            <form class="sform" data-panel="tire" method="get" action="{{ route('fitment') }}" hidden>
                <label style="grid-column:span 3">{{ t('fit.box.tire_size', 'مقاس الكاوتش') }} <x-store.help key="fit.size" />
                    <input name="size" required class="ltr" placeholder="205/55 R16" maxlength="20" value="{{ request('size') }}"></label>
                <span></span>
                <button class="btn b-red" type="submit">{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif

        @if (in_array('rim', $tabs, true))
            <form class="sform" data-panel="rim" method="get" action="{{ route('fitment') }}" hidden>
                <label>{{ t('fit.box.rim_d', 'قطر الجنط') }}<select name="rd" required>@foreach (range(13, 22) as $d)<option value="{{ $d }}" @selected((int) request('rd', 16) === $d)>{{ $d }}"</option>@endforeach</select></label>
                <label>PCD <x-store.help key="attr.pcd" /><select name="pcd"><option value="">{{ t('store.search.any', 'أي') }}</option>@foreach ($pcds as $p)<option @selected(request('pcd') === $p)>{{ $p }}</option>@endforeach</select></label>
                <span></span><span></span>
                <button class="btn b-red" type="submit">{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif
    </div>
    @if (Route::has('fitment.read'))
        <a class="fit-dontknow" href="{{ route('fitment.read') }}">{{ t('fit.box.dont_know', 'مش عارف مقاسك؟ اقرا كاوتشك ←') }}</a>
    @endif
</div>
