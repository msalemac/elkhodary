{{--
    🚗 "هيركب على عربيتي؟" + "يركب على: …" في صفحة الطقم (STEP 26 — 01 §9.6، 02 §9)
    نفس قوايم "اختار لعربيتك" — والنتيجة من /fitment/api/check · العربية بتتفتكر على الجهاز ده للطقم الجاي.
--}}
<div class="box fit-check">
    {{-- FIX-101: مقفول لحد ما العميل يضغط (أو لو عربيته متسجلة على الجهاز بيتفتح لوحده بالنتيجة) --}}
    <details class="fit-acc" data-fit-acc>
    <summary><h3><x-site-icon name="car-profile" weight="fill" />{{ t('fit.check.title', 'هيركب على عربيتي؟') }}</h3><span class="fit-acc-go">{{ t('fit.check.open', 'افحص لعربيتك') }}</span></summary>
    <p class="fit-acc-help">{{ t('fit.check.hint', 'اختار عربيتك ونقولك يركب ولا لأ.') }} <x-store.help key="fit.check" /></p>

    <div class="fit-check-saved" data-fit-saved hidden>
        <span>{{ t('fit.check.your_car', 'عربيتك:') }} <b data-fit-saved-label></b></span>
        <button type="button" class="fclear" data-fit-forget>{{ t('fit.check.change', 'غيّر') }}</button>
    </div>

    <form class="sform fit-car" data-fit-car data-check="{{ route('fitment.api.check') }}" data-item="{{ $item->id }}"
          data-api="{{ url('fitment/api') }}">
        <label>{{ t('fit.make', 'الماركة') }}
            <select name="make" required>
                <option value="">{{ t('fit.pick', 'اختار') }}</option>
                @foreach ($fit['makes'] as $mk)<option value="{{ $mk['slug'] }}">{{ $mk['label'] }}</option>@endforeach
            </select></label>
        <label>{{ t('fit.model', 'الموديل') }}<select name="model" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
        <label>{{ t('fit.year', 'السنة') }}<select name="year" required disabled><option value="">{{ t('fit.pick', 'اختار') }}</option></select></label>
        <label class="fit-trim" hidden>{{ t('fit.trim', 'الفئة') }}<select name="car" disabled></select></label>
        <button class="btn b-red" type="submit" disabled>{{ t('fit.check.go', 'افحص') }}</button>
    </form>

    <div class="fit-check-out" data-fit-out hidden></div>
    </details>

    @if ($fit['fits'])
        <div class="fit-fits">
            <b>{{ t('fit.check.fits_on', 'يركب على:') }}</b>
            <span>{{ implode('، ', $fit['fits']) }}{{ count($fit['fits']) >= 10 ? '…' : '' }}</span>
            <x-store.help key="fit.fits" />
        </div>
    @endif
</div>
