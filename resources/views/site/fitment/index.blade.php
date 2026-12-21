{{-- 🛞 /fitment — البوكس + نتيجة تاب "بمقاس الكاوتش" أو "بمقاس الجنط" (STEP 25) --}}
@extends('layouts.site')
@section('title', t('fit.title', 'اختار لعربيتك') . ($result && $mode === 'tire' ? ' — ' . $result['size'][0] . '/' . $result['size'][1] . ' R' . $result['size'][2] : ''))
@section('description', t('fit.meta', 'اختار ماركة وموديل وسنة عربيتك، ونطلعلك الجنوط والكاوتش والإضافات اللي تركب عليها من المتاح عندنا في مركز الخضري.'))
@if ($result)
    @section('noindex', '1')
@endif

@section('content')
    <section class="band">
        <div class="wrap fit">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('fit.title', 'اختار لعربيتك') }}</span></nav>
            @include('site.fitment.box', ['makes' => $makes, 'tabs' => $tabs])

            @if ($result)
                <div class="fit-summary" style="margin-top:20px">{{ $result['summary'] }}</div>
                @foreach ($result['groups'] as $kind => $groups)
                    @include('site.fitment.groups', ['kind' => $kind, 'groups' => $groups])
                @endforeach
                @if ($mode === 'tire' && ! empty($result['alternatives']))
                    <div class="box" style="margin-top:16px">
                        <div class="flabel">{{ t('fit.alts_other_rims', 'لو عايز تغيّر قطر الجنط') }} <x-store.help key="fit.new_rim" /></div>
                        <div class="chips" style="margin-top:8px">
                            @foreach ($result['alternatives'] as $d => $sizes)
                                @foreach ($sizes as $sz)<a class="ltr" href="{{ route('fitment', ['size' => $sz]) }}">{{ $d }}": {{ $sz }}</a>@endforeach
                            @endforeach
                        </div>
                        <a href="{{ route('fitment.calculator', ['size' => $result['size'][0] . '/' . $result['size'][1] . 'R' . $result['size'][2]]) }}" style="font-weight:800;color:var(--red-t)">{{ t('fit.open_calc', 'افتح حاسبة المقاسات ←') }}</a>
                    </div>
                @endif
                @include('site.fitment.legend')
            @else
                <div class="fit-tools">
                    <a class="box" href="{{ route('fitment.read') }}"><x-site-icon name="magnifying-glass" /><b>{{ t('fit.read', 'اقرا كاوتشك') }}</b><small>{{ t('fit.read_sub', 'معنى كل رقم وحرف على جنب الفردة') }}</small></a>
                    <a class="box" href="{{ route('fitment.calculator') }}"><x-site-icon name="calculator" /><b>{{ t('fit.calc', 'حاسبة المقاسات') }}</b><small>{{ t('fit.calc_sub', 'البدائل والتكبير والعداد') }}</small></a>
                    <a class="box" href="{{ route('fitment.compare') }}"><x-site-icon name="scales" /><b>{{ t('fit.compare', 'قارن مقاسين') }}</b><small>{{ t('fit.compare_sub', 'الفرق بالرسمة والأرقام') }}</small></a>
                </div>
            @endif

            @if ($credit)
                <p class="fit-credit"><a href="{{ \Modules\Catalog\Support\Fitment\Ankusi::CREDIT_URL }}" target="_blank" rel="noopener">{{ \Modules\Catalog\Support\Fitment\Ankusi::CREDIT }}</a></p>
            @endif
        </div>
    </section>
@endsection
