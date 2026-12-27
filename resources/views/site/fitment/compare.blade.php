{{-- ⚖️ قارن مقاسين (01 §10 · 02 §5) --}}
@extends('layouts.site')
@section('title', t('fit.compare', 'قارن مقاسين') . ' — ' . t('fit.tools', 'أدوات المقاسات'))
@section('description', t('fit.compare_meta', 'قارن مقاسين كاوتش: القطر والجنب والعرض والمحيط والعداد والارتفاع، برسمة بالحجم النسبي.'))

@section('content')
    <x-fitment.frame tool="compare" :fit="$fit"
        :steps="[t('fit.cmp.s1', 'اكتب الكاوتش الحالي'), t('fit.cmp.s2', 'اكتب الكاوتش الجديد'), t('fit.cmp.s3', 'شوف الفرق وابعته لنا')]"
        :guide="t('fit.cmp.guide', 'اكتب المقاسين زي ما هم مكتوبين على الكاوتش (205/55 R16).\nالرسمة بالحجم النسبي: الأحمر الجديد فوق الرمادي الحالي.\nالجدول بيقارن القطر والجنب والعرض والمحيط واللفّات، والعداد والارتفاع.')">
        <div class="fit-grid" data-fit="compare">
            <div class="box">
                <label class="flabel" for="cmpA">{{ t('fit.cmp.a', 'الكاوتش الحالي') }} <x-store.help key="fit.size" /></label>
                <input id="cmpA" class="fit-input ltr" value="{{ $a[0] }}/{{ $a[1] }} R{{ $a[2] }}" maxlength="20">
                <label class="flabel" for="cmpB" style="margin-top:10px">{{ t('fit.cmp.b', 'الكاوتش الجديد') }}</label>
                <input id="cmpB" class="fit-input ltr" value="{{ $b[0] }}/{{ $b[1] }} R{{ $b[2] }}" maxlength="20">
                <p class="err" id="cmpErr" hidden></p>
                <div class="fit-verdict" id="cmpVerdict"></div>
            </div>
            <div class="box fit-visual"><div class="cmp-key" id="cmpKey"></div><svg viewBox="0 0 400 260" class="cmp-svg" id="cmpSvg" aria-hidden="true"></svg></div>
        </div>
        <div class="box" style="margin-top:16px">
            <div class="fit-table-wrap"><table class="fit-table stack"><thead><tr><th></th><th>{{ t('fit.cmp.a', 'الكاوتش الحالي') }}</th><th>{{ t('fit.cmp.b', 'الكاوتش الجديد') }}</th><th>{{ t('fit.diff', 'الفرق') }}</th></tr></thead><tbody id="cmpTable"></tbody></table></div>
        </div>
    </x-fitment.frame>
@endsection

@push('scripts')<script src="{{ asset('js/fitment.js') }}?v={{ @filemtime(public_path('js/fitment.js')) }}" defer></script>@endpush
