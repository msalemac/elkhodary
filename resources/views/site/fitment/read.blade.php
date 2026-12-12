{{-- 🔎 اقرا كاوتشك (01 §10 · 02 §5) --}}
@extends('layouts.site')
@section('title', t('fit.read', 'اقرا كاوتشك') . ' — ' . t('fit.tools', 'أدوات المقاسات'))
@section('description', t('fit.read_meta', 'اعرف معنى كل حرف ورقم مكتوب على جنب الكاوتش: العرض والنسبة والقطر والحمل والسرعة وتاريخ الإنتاج.'))

@section('content')
    <x-fitment.frame tool="read" :fit="$fit"
        :steps="[t('fit.read.s1', 'اكتب الكود اللي على جنب كاوتشك'), t('fit.read.s2', 'اضغط أي جزء من الكود'), t('fit.read.s3', 'اقرا معناه بالعربي')]"
        :guide="t('fit.read.guide', 'الكود مكتوب على جنب الفردة بخط كبير، زي: 205/55 R16 91V.\nوتاريخ الإنتاج بعد كلمة DOT: آخر 4 أرقام (مثلًا 2321 = الأسبوع 23 من 2021).\nاكتب الكود في الخانة، والرسمة والشرح هيتغيروا لوحدهم.')">
        <div class="fit-grid" data-fit="read">
            <div class="box">
                <label class="flabel" for="tireCode">{{ t('fit.read.code', 'كود الكاوتش') }} <x-store.help key="fit.read.code" /></label>
                <input id="tireCode" class="fit-input ltr" value="{{ $code }}" maxlength="40" autocomplete="off" spellcheck="false"
                       placeholder="P215/65R15 95H · DOT 2321">
                <div class="fit-parts ltr" id="tireParts"></div>
                <p class="err" id="tireErr" hidden></p>
            </div>
            <div class="box fit-visual">
                <svg viewBox="0 0 400 230" class="tire-svg" aria-hidden="true">
                    <path d="M20 210 A180 180 0 0 1 380 210" fill="none" stroke="#1d1f23" stroke-width="72"/>
                    <path id="arc" d="M45 210 A155 155 0 0 1 355 210" fill="none"/>
                    <text font-size="26" font-weight="800" letter-spacing="2" fill="#e5e7eb" text-anchor="middle"><textPath href="#arc" startOffset="50%" id="tireText">P215/65R15 95H</textPath></text>
                    <path d="M95 210 A105 105 0 0 1 305 210" fill="none" stroke="#9ca3af" stroke-width="14"/>
                </svg>
                <div class="fit-explain" id="tireExplain">
                    <b>{{ t('fit.read.pick', 'اضغط على أي جزء من الكود') }}</b>
                    <p class="note">{{ t('fit.read.pick_sub', 'كل رقم وحرف ليه معنى — والشرح هيظهر هنا.') }}</p>
                </div>
            </div>
        </div>
    </x-fitment.frame>
@endsection

@push('scripts')<script src="{{ asset('js/fitment.js') }}?v={{ @filemtime(public_path('js/fitment.js')) }}" defer></script>@endpush
