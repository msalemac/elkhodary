{{-- "اطلب نكلمك" جوه نافذة استفسر (STEP 18 · الميعاد STEP 21b) — store.js بيملا item_id و subject من الزرار --}}
<form class="form" id="cbForm" method="post" action="{{ route('store.inquiry') }}" data-ajax>
    @csrf
    <b>{{ t('store.cb.title', 'أو سيب رقمك ونكلّمك') }}</b>
    <input type="hidden" name="item_id">
    <input type="hidden" name="subject">
    <input type="hidden" name="source" value="callback">
    <input type="text" name="website" tabindex="-1" autocomplete="off" hidden>
    <div class="two2">
        <label>{{ t('store.form.name', 'الاسم') }}<input name="name" required maxlength="80" autocomplete="name"></label>
        <label>{{ t('store.form.phone', 'الموبايل') }}<input name="phone" required inputmode="tel" maxlength="20" autocomplete="tel" dir="ltr"></label>
    </div>
    <div class="two2">
        @if ($site['store']?->callback_time_enabled ?? true)
            <label>{{ t('store.cb.time', 'الميعاد المناسب') }}<select name="preferred_time">@foreach (\Modules\Catalog\Models\Inquiry::TIMES as $k => $label)<option value="{{ $k }}">{{ t('store.cb.time.' . $k, $label) }}</option>@endforeach</select></label>
        @endif
        <label>{{ t('store.form.governorate', 'المحافظة') }}<select name="governorate">@foreach (\Modules\Catalog\Support\Egypt::GOVERNORATES as $g)<option>{{ $g }}</option>@endforeach</select></label>
    </div>
    <button class="btn b-red" type="submit">{{ t('store.cb.submit', 'اطلب نكلمك') }}</button>
    <div class="ok" hidden></div>
    <div class="err" hidden></div>
</form>
