{{--
    نافذة "استفسر" (النموذج المعتمد): بتتفتح من أي زرار عليه data-ask='{"title","code","img","wa"}'
    واتساب برسالة فيها الاسم والكود · اتصال · و"اطلب نكلمك" (بيشتغل من STEP 18 — قبلها مستخبي).
--}}
@php
    $phone = $site['contact']['phones'][0]['number'] ?? null;
    $closed = $site['contact']['hours']['open_now'] === false;
@endphp
<div class="ov" id="ask" role="dialog" aria-modal="true" aria-labelledby="askTitle" hidden>
    <div class="sheet">
        <div class="sh-top">
            <div class="thumb" id="askThumb"></div>
            <div><b id="askTitle"></b><div class="code ltr" id="askCode"></div></div>
            <button class="x" type="button" data-close aria-label="{{ t('store.close', 'إغلاق') }}">×</button>
        </div>
        @if ($closed)
            <div class="after-hours">{{ t('store.after_hours', 'إحنا خارج مواعيد العمل دلوقتي. سيب رسالتك وهنرد عليك أول ما نفتح.') }}</div>
        @endif
        <div class="acts">
            <a class="btn b-wa" id="askWa" href="#" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.whatsapp', 'واتساب') }}</a>
            @if ($phone)
                <a class="btn b-red" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}"><x-site-icon name="phone" weight="fill" />{{ t('store.call', 'اتصال') }}</a>
            @endif
        </div>
        <p class="note">{{ t('store.ask.note', '💳 التقسيط متاح في المركز · ادفع كاش أو فيزا أو محفظة · شحن لكل المحافظات') }}</p>
        @if (Route::has('store.inquiry'))
            @include('site.partials.callback-form')
        @endif
    </div>
</div>

<div class="ov lb" id="lb" role="dialog" aria-modal="true" aria-label="{{ t('store.zoom', 'تكبير الصورة') }}" hidden>
    <button class="x lbx" type="button" data-close aria-label="{{ t('store.close', 'إغلاق') }}">×</button>
    <div class="lbin" id="lbin"><img id="lbImg" alt=""></div>
    <div class="lbnav"><button type="button" id="lbPrev" aria-label="{{ t('store.prev', 'السابقة') }}">›</button><span id="lbCount"></span><button type="button" id="lbNext" aria-label="{{ t('store.next', 'التالية') }}">‹</button></div>
</div>
