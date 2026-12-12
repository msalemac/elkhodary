{{--
    "بلّغني لما ييجي" — بيتبعت لـ store.notify (STEP 18: notify_requests) · لو الـ route لسه مش موجود ← زرار واتساب بالمواصفات.
    محتاج: $category · $title · $summary · $notifyConditions · $notifyFilters
--}}
@php
    $waText = t('store.notify.wa', 'السلام عليكم، بدوّر على :what — بلّغوني لما ييجي', ['what' => trim($category->name . ' ' . ($summary ?? ''))]);
    $wa = \Modules\System\Support\Site::whatsapp($waText);
@endphp
<div class="empty">
    <b>{{ $title }}</b>
    @if (Route::has('store.notify'))
        <p class="note">{{ t('store.notify.sub', 'سيب رقمك، وأول ما يوصل طقم مطابق هنبلّغك على واتساب. الطلب ساري 30 يوم.') }}</p>
        <form class="nform" method="post" action="{{ route('store.notify') }}" data-ajax>
            @csrf
            <input type="hidden" name="category_id" value="{{ $category->id }}">
            <input type="hidden" name="filters" value="{{ json_encode($notifyFilters ?? [], JSON_UNESCAPED_UNICODE) }}">
            <input type="text" name="website" tabindex="-1" autocomplete="off" hidden>
            <label>{{ t('store.form.name', 'الاسم') }}<input name="name" required maxlength="80" autocomplete="name"></label>
            <label>{{ t('store.form.phone', 'الموبايل') }}<input name="phone" required inputmode="tel" maxlength="20" autocomplete="tel" dir="ltr"></label>
            <label>{{ t('store.form.governorate', 'المحافظة') }}<select name="governorate">@foreach (\Modules\Catalog\Support\Egypt::GOVERNORATES as $g)<option>{{ $g }}</option>@endforeach</select></label>
            <label>{{ t('store.cat.condition', 'الحالة') }}<select name="condition_id"><option value="">{{ t('store.notify.any', 'أي حالة') }}</option>@foreach ($notifyConditions ?? [] as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach</select></label>
            <button class="btn b-red" type="submit">{{ t('store.notify.submit', 'بلّغني لما ييجي') }}</button>
        </form>
        <div class="ok" hidden></div>
        <div class="err" hidden></div>
    @elseif ($wa)
        <p class="note">{{ t('store.notify.wa_sub', 'ابعتلنا المواصفات على واتساب ونبلّغك أول ما يوصل.') }}</p>
        <div><a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('store.notify.wa_btn', 'اطلبه على واتساب') }}</a></div>
    @endif
</div>
