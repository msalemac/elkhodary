{{-- 🧰 F-80: /fitment/tools — صفحة أدوات المقاسات (الأدوات نفسها وترتيبها من إعدادات أدوات المقاسات) --}}
@extends('layouts.site')
@section('title', t('fit.tools', 'أدوات المقاسات'))
@section('description', t('fit.tools_meta', 'اقرا مقاس كاوتشك، واحسب المقاسات البديلة لو هتغيّر الجنط، وقارن بين مقاسين — أدوات مجانية من الخضري.'))

@section('content')
    <section class="band">
        <div class="wrap fit">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('fit.tools', 'أدوات المقاسات') }}</span></nav>
            <h1 class="pt">{{ t('fit.tools', 'أدوات المقاسات') }} <x-store.help key="fit.tools_page" /></h1>
            <p class="lead">{{ t('fit.tools_lead', 'اختار الأداة: اعرف مقاسك من جنب الكاوتش، أو احسب البدائل لو هتكبّر الجنط، أو قارن مقاسين قبل ما تشتري.') }}</p>
            @include('site.fitment.tools-bar')
            @if (Route::has('fitment'))
                <p><a href="{{ route('fitment') }}" style="font-weight:800;color:var(--red-t)">{{ t('fit.tools_to_finder', 'عارف عربيتك؟ اختار لعربيتك ←') }}</a></p>
            @endif
        </div>
    </section>
@endsection
