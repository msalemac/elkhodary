{{-- 📢 مكان إعلان (H-2) — @include('site.partials.ad', ['slot' => 'header|category|item|footer']) — مقفول/من غير صورة = ولا حاجة --}}
@php
    $ad = class_exists(\Modules\Services\Models\AdSlot::class) ? \Modules\Services\Models\AdSlot::live($slot) : null;
@endphp
@if ($ad)
    <aside class="adslot adslot-{{ $slot }}" aria-label="{{ t('ads.label', 'إعلان') }}">
        <span class="ad-tag">{{ t('ads.label', 'إعلان') }}</span>
        @if ($ad->url)<a href="{{ route('ad.go', $ad->key) }}" target="_blank" rel="sponsored noopener">@endif
            <picture>
                @if ($ad->image_mobile)<source media="(max-width: 640px)" srcset="{{ \Modules\Content\Support\Blocks::storageUrl($ad->image_mobile) }}">@endif
                <img src="{{ \Modules\Content\Support\Blocks::storageUrl($ad->image) }}" @imgsize(\Modules\Content\Support\Blocks::storageUrl($ad->image)) alt="{{ $ad->alt ?: t('ads.label', 'إعلان') }}" loading="lazy">
            </picture>
        @if ($ad->url)</a>@endif
    </aside>
@endif
