{{-- FIX-92: سطر صغير بدل صندوق "اختار لعربيتك" في صفحات الأقسام (اللوحة ← اختار لعربيتك ← يظهر في) --}}
<a class="fit-line" href="{{ route('fitment') }}">
    <x-site-icon name="steering-wheel" weight="fill" />
    <span><b>{{ t('fit.box.title', 'اختار لعربيتك') }}</b> — {{ t('fit.line.sub', 'ورّيني اللي يركب على عربيتي') }}</span>
    <span aria-hidden="true">←</span>
</a>
