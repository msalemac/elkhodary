{{--
    إطار أدوات المقاسات (STEP 22): تابات الأدوات التلاتة · 3 خطوات ثابتة فوق · "إزاي أستخدم الأداة؟" · "مش فاهم النتيجة؟ ابعتهالنا"
    <x-fitment.frame tool="calculator" :fit="$fit" :steps="[...]" guide="...">المحتوى</x-fitment.frame>
--}}
@props(['tool', 'fit', 'steps' => [], 'guide' => ''])
@php
    $tools = [
        'read' => ['route' => 'fitment.read', 'icon' => 'magnifying-glass', 'label' => t('fit.read', 'اقرا كاوتشك')],
        'calculator' => ['route' => 'fitment.calculator', 'icon' => 'calculator', 'label' => t('fit.calc', 'حاسبة المقاسات')],
        'compare' => ['route' => 'fitment.compare', 'icon' => 'scales', 'label' => t('fit.compare', 'قارن مقاسين')],
    ];
@endphp
<section class="band">
    <div class="wrap fit">
        <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><span>{{ t('fit.tools', 'أدوات المقاسات') }}</span></nav>
        <h1 class="pt">{{ $tools[$tool]['label'] }}</h1>

        <nav class="subtabs fit-tabs" aria-label="{{ t('fit.tools', 'أدوات المقاسات') }}">
            @foreach ($tools as $k => $x)
                <a href="{{ route($x['route']) }}" class="{{ $k === $tool ? 'on' : '' }}" @if ($k === $tool) aria-current="page" @endif>
                    <x-site-icon :name="$x['icon']" /> {{ $x['label'] }}</a>
            @endforeach
        </nav>

        <ol class="fit-steps">
            @foreach ($steps as $i => $st)<li><span>{{ $i + 1 }}</span>{{ $st }}</li>@endforeach
        </ol>

        {{ $slot }}

        <div class="fit-foot">
            <details class="box fit-guide">
                <summary><x-site-icon name="question" /> {{ t('fit.how', 'إزاي أستخدم الأداة؟') }}</summary>
                <div class="page-content">{!! nl2br(e(str_replace('\n', "\n", $guide))) !!}</div>
            </details>
            @if ($fit['wa'])
                <a class="btn b-wa" href="#" data-fit-wa><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('fit.send_us', 'مش فاهم النتيجة؟ ابعتهالنا') }}</a>
            @endif
        </div>
    </div>
</section>
<script type="application/json" id="fitConfig">{!! json_encode($fit, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
