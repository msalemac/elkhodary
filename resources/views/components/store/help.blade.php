{{--
    ⓘ للعميل في واجهة المعرض (FIX-41 — مبدأ 01 #4): <x-store.help key="attr.pcd" />
    الشرح من مركز الشروحات (نسخة العميل). مفيش شرح ← مفيش أيقونة (الفاضي يستخبى).
--}}
@props(['key'])
@php
    $h = $key ? \Modules\System\Support\Help::get($key, 'site') : null;
@endphp
@if ($h)
    <span class="qh" data-qh>
        <button type="button" class="qh-btn" data-qh-toggle aria-label="{{ t('store.help.what', 'يعني إيه') }} {{ $h['title'] }}" aria-expanded="false">ⓘ</button>
        <span class="qh-pop" role="tooltip" hidden>
            <b>{{ $h['title'] }}</b>
            {{ \Modules\System\Support\Help::html($h['body_customer'] ?: $h['short']) }}
            {{-- CLOSE-4: 👍👎 + عدّ الفتح (store.js ← /help/f) --}}
            <span class="qh-fb" data-qh-key="{{ $key }}"><small>{{ t('store.help.useful', 'مفيد؟') }}</small><button type="button" data-qh-vote="up" aria-label="مفيد">👍</button><button type="button" data-qh-vote="down" aria-label="مش واضح">👎</button></span>
        </span>
    </span>
@endif
