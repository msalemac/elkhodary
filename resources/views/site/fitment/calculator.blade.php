{{-- 🧮 حاسبة المقاسات (01 §10 · 02 §5) --}}
@extends('layouts.site')
@section('title', t('fit.calc', 'حاسبة المقاسات') . ' — ' . t('fit.tools', 'أدوات المقاسات'))
@section('description', t('fit.calc_meta', 'اكتب مقاس كاوتشك واختار قطر الجنط الجديد: هتعرف المقاسات البديلة وفرق القطر والعداد والارتفاع، والمتاح عندنا.'))

@section('content')
    <x-fitment.frame tool="calculator" :fit="$fit"
        :steps="[t('fit.calc.s1', 'اكتب مقاسك الحالي'), t('fit.calc.s2', 'اختار قطر الجنط الجديد'), t('fit.calc.s3', 'شوف البدائل والمتاح عندنا')]"
        :guide="t('fit.calc.guide', 'المقاس مكتوب على جنب الكاوتش: 205/55 R16 = العرض 205 مم، والنسبة 55٪، والقطر 16 بوصة.\nاختار قطر الجنط اللي عايزه (نفس الأصلي أو أكبر).\nالبدائل مترتبة من الأقرب للأصلي: ممتاز = فرق صغير جدًا، ومقبول = في الحدود.\nالعداد: لما عداد عربيتك يقول 100، سرعتك الحقيقية هتبقى كام.')">
        <div class="fit-grid" data-fit="calculator">
            <div class="box">
                <div class="flabel">{{ t('fit.calc.current', 'مقاسك الحالي') }} <x-store.help key="fit.size" /></div>
                <div class="fit-size">
                    <label>{{ t('fit.width', 'العرض') }}<input type="number" id="cW" value="{{ $size[0] }}" min="125" max="355" step="5" inputmode="numeric"></label>
                    <span>/</span>
                    <label>{{ t('fit.ratio', 'النسبة') }}<input type="number" id="cR" value="{{ $size[1] }}" min="25" max="85" step="5" inputmode="numeric"></label>
                    <span>R</span>
                    <label>{{ t('fit.diameter', 'القطر') }}<input type="number" id="cD" value="{{ $size[2] }}" min="12" max="26" inputmode="numeric"></label>
                </div>
                <div class="flabel" style="margin-top:12px">{{ t('fit.calc.new_rim', 'قطر الجنط الجديد') }} <x-store.help key="fit.new_rim" /></div>
                <div class="vpick" id="cRims" data-rim="{{ $rim }}"></div>
                <p class="err" id="cErr" hidden></p>
            </div>
            <div class="box">
                <div class="flabel">{{ t('fit.calc.yours', 'فردتك دلوقتي') }}</div>
                <div class="fit-stats" id="cStats"></div>
            </div>
        </div>

        <div class="box" style="margin-top:16px">
            <div class="flabel">{{ t('fit.calc.alts', 'المقاسات البديلة') }} <x-store.help key="fit.diff" /></div>
            <div class="fit-table-wrap">
                <table class="fit-table stack">
                    <thead><tr>
                        <th>{{ t('fit.size', 'المقاس') }} <x-store.help key="fit.size" /></th>
                        <th>{{ t('fit.total', 'القطر') }} <x-store.help key="fit.total" /></th>
                        <th>{{ t('fit.diff', 'الفرق') }} <x-store.help key="fit.diff" /></th>
                        <th>{{ t('fit.speedo', 'العداد 100 =') }} <x-store.help key="fit.speedo" /></th>
                        <th>{{ t('fit.height', 'الارتفاع') }} <x-store.help key="fit.height" /></th>
                        <th>{{ t('fit.stock', 'عندنا؟') }} <x-store.help key="fit.stock" /></th>
                    </tr></thead>
                    <tbody id="cAlts"></tbody>
                </table>
            </div>
        </div>
    </x-fitment.frame>
@endsection

@push('scripts')<script src="{{ asset('js/fitment.js') }}?v={{ @filemtime(public_path('js/fitment.js')) }}" defer></script>@endpush
