{{--
    🛞 بوكس "اختار لعربيتك" (STEP 25 — 01 §9.1، 02 §4.1): بالعربية · بمقاس الكاوتش · بمقاس الجنط
    بيتعرض في: /fitment · الرئيسية (بوكس fitment) — محتاج $makes ، واختياري: $tabs · $title · $preset (['make','model','year','car'])
    القوايم المتتابعة من /fitment/api (store.js: [data-fit-box]). "ورّيني المناسب" مقفول لحد ما السنة تتختار.
--}}
@php
    $tabs = $tabs ?? ['car', 'tire', 'rim'];
    // FIX-69: حجم الأيقونات + تاب جديد (اللوحة ← اختار لعربيتك والمقاسات ← أماكن الظهور والشكل)
    $fw = \Modules\Catalog\Support\Fitment\Widget::settings();
    $fwIcon = \Modules\Catalog\Support\Fitment\Widget::ICON[$fw?->widget_icon ?? 'md'] ?? 24;
    $fwNew = (bool) ($fw?->widget_new_tab ?? false);
    $pcds = rescue(fn () => \Illuminate\Support\Facades\DB::table('attribute_options')->join('attributes', 'attributes.id', '=', 'attribute_options.attribute_id')
        ->where('attributes.key', 'pcd')->orderBy('attribute_options.sort_order')->pluck('attribute_options.value')->all(), [], false);
@endphp
@php($fbN = request()->attributes->get('fitbox_n', 0) + 1)
@php(request()->attributes->set('fitbox_n', $fbN))
@php($fb = 'fb' . $fbN)   {{-- FIX-89: id فريد لكل نسخة (الصفحة ممكن تعرض البوكس مرتين) — عشان الـ label يتربط بالقايمة مش بزرار ⓘ --}}
<div class="fitbox" data-fit-box data-api="{{ url('fitment/api') }}" data-result="{{ url('fitment') }}" @if ($fwNew) data-newtab="1" @endif style="--fw-ic:{{ $fwIcon }}px">
    <span class="fitbox-wheel" aria-hidden="true"><x-site-icon name="tire" weight="duotone" /></span>
    <div class="fitbox-head">
        @php($hTag = ($h1 ?? false) ? 'h1' : 'h2')   {{-- FIX-88: H1 في صفحة /fitment بس --}}
        <{{ $hTag }} class="fitbox-title"><x-site-icon name="steering-wheel" weight="fill" /> {{ $title ?? t('fit.box.title', 'اختار لعربيتك') }} <x-store.help key="fit.box" /></{{ $hTag }}>
        <ol class="fit-steps mini">
            <li><span>1</span>{{ t('fit.box.s1', 'اختار عربيتك') }}</li>
            <li><span>2</span>{{ t('fit.box.s2', 'ورّيني المناسب') }}</li>
            <li><span>3</span>{{ t('fit.box.s3', 'استفسر') }}</li>
        </ol>
    </div>
    <div data-tabs>
        <div class="stabs fit-tabs2" role="tablist">
            <span class="stabs-ink" aria-hidden="true"></span>
            @if (in_array('car', $tabs, true))<button type="button" role="tab" data-tab="car" class="ft-car"><x-site-icon name="car-profile" weight="fill" />{{ t('fit.box.by_car', 'بالعربية') }}</button>@endif
            @if (in_array('tire', $tabs, true))<button type="button" role="tab" data-tab="tire" class="ft-tire"><x-site-icon name="tire" weight="fill" />{{ t('fit.box.by_tire', 'بمقاس الكاوتش') }}</button>@endif
            @if (in_array('rim', $tabs, true))<button type="button" role="tab" data-tab="rim" class="ft-rim"><x-site-icon name="circle-dashed" weight="bold" />{{ t('fit.box.by_rim', 'بمقاس الجنط') }}</button>@endif
        </div>

        @if (in_array('car', $tabs, true))
            <form class="sform fit-car" data-panel="car" data-fit-car data-unsure="{{ t('fit.unsure', 'مش متأكد') }}">
                <label for="{{ $fb }}-make">{{ t('fit.make', 'الماركة') }} <x-store.help key="fit.make" />
                    <select id="{{ $fb }}-make" name="make" required>
                        <option value="">{{ t('fit.pick', 'اختار') }}</option>
                        @php($pop = collect($makes)->where('popular', true))
                        @if ($pop->isNotEmpty())
                            <optgroup label="{{ t('fit.popular', 'الأشهر في مصر') }}">@foreach ($pop as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach</optgroup>
                            <optgroup label="{{ t('fit.all_makes', 'كل الماركات') }}">@foreach (collect($makes)->where('popular', false) as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach</optgroup>
                        @else
                            @foreach ($makes as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach
                        @endif
                    </select></label>
                <label for="{{ $fb }}-model">{{ t('fit.model', 'الموديل') }} <x-store.help key="fit.model" /><select id="{{ $fb }}-model" name="model" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
                <label for="{{ $fb }}-year">{{ t('fit.year', 'السنة') }} <x-store.help key="fit.year" /><select id="{{ $fb }}-year" name="year" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
                <label class="fit-trim" for="{{ $fb }}-car" hidden>{{ t('fit.trim', 'الفئة') }} <x-store.help key="fit.trim" /><select id="{{ $fb }}-car" name="car" disabled></select></label>
                <button class="btn b-red" type="submit" disabled>{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif

        @if (in_array('tire', $tabs, true))
            <form class="sform" data-panel="tire" method="get" action="{{ route('fitment') }}" @if ($fwNew) target="_blank" @endif hidden>
                <label style="grid-column:span 3" for="{{ $fb }}-size">{{ t('fit.box.tire_size', 'مقاس الكاوتش') }} <x-store.help key="fit.size" />
                    <input id="{{ $fb }}-size" name="size" required class="ltr" placeholder="205/55 R16" maxlength="20" value="{{ request('size') }}"></label>
                <span></span>
                <button class="btn b-red" type="submit">{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif

        @if (in_array('rim', $tabs, true))
            <form class="sform" data-panel="rim" method="get" action="{{ route('fitment') }}" @if ($fwNew) target="_blank" @endif hidden>
                <label for="{{ $fb }}-rd">{{ t('fit.box.rim_d', 'قطر الجنط') }}<select id="{{ $fb }}-rd" name="rd" required>@foreach (range(13, 22) as $d)<option value="{{ $d }}" @selected((int) request('rd', 16) === $d)>{{ $d }}"</option>@endforeach</select></label>
                <label for="{{ $fb }}-pcd">PCD <x-store.help key="attr.pcd" /><select id="{{ $fb }}-pcd" name="pcd"><option value="">{{ t('store.search.any', 'أي') }}</option>@foreach ($pcds as $p)<option @selected(request('pcd') === $p)>{{ $p }}</option>@endforeach</select></label>
                <span></span><span></span>
                <button class="btn b-red" type="submit">{{ t('fit.show', 'ورّيني المناسب') }}</button>
            </form>
        @endif
    </div>
    {{-- F-80: الأدوات ليها صفحة وبوكس لوحدهم — هنا لينك بس --}}
    @if (Route::has('fitment.tools') && \Modules\Catalog\Support\Fitment\Widget::tools())
        <a class="fit-dontknow" href="{{ route('fitment.tools') }}">{{ t('fit.box.dont_know2', 'مش عارف مقاسك؟ أدوات المقاسات ←') }}</a>
    @endif
</div>
