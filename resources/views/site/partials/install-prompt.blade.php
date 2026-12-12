{{-- 📲 "سطّب التطبيق" (STEP 21b — 01 §25.4): بيظهر من تاني زيارة، ومش بيتكرر لو رفض. على آيفون بيشرح "إضافة للشاشة الرئيسية" --}}
<div class="installbar" id="installBar" hidden>
    <span class="ic2"><x-site-icon name="device-mobile" weight="fill" /></span>
    <div>
        <b>{{ t('pwa.install_title', 'سطّب تطبيق الخضري') }}</b>
        <small data-ios hidden>{{ t('pwa.install_ios', 'اضغط زرار المشاركة ⬆️ ← "إضافة إلى الشاشة الرئيسية"') }}</small>
        <small data-android>{{ t('pwa.install_sub', 'يفتح بأيقونة على موبايلك من غير المتصفح') }}</small>
    </div>
    <button class="btn b-red" type="button" data-install-yes>{{ t('pwa.install', 'سطّب') }}</button>
    <button class="x" type="button" data-install-no aria-label="{{ t('pwa.not_now', 'مش دلوقتي') }}">×</button>
</div>
