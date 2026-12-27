{{-- ❓ أسئلة مرتبطة (S-4) — @include('site.faq.related', ['service' => id, 'category' => id, 'item' => id]) — فاضي = مش بيظهر --}}
@php
    $faqs = class_exists(\Modules\Services\Models\Faq::class)
        ? \Modules\Services\Models\Faq::related($service ?? null, $category ?? null, $item ?? null)
        : collect();
@endphp
@if ($faqs->isNotEmpty())
    <div class="bk-faq faq-related" style="margin-top:28px">
        <h3 class="bk-h3">{{ t('faq.related', 'أسئلة مرتبطة') }}</h3>
        @foreach ($faqs as $f)@include('site.faq.item', ['f' => $f])@endforeach
        @if (Route::has('faq'))<a class="more" href="{{ route('faq') }}">{{ t('faq.all', 'كل الأسئلة ←') }}</a>@endif
    </div>
    @if ($schema ?? true)
    @push('head')
        <script type="application/ld+json">{!! json_encode(['@' . 'context' => 'https://schema.org', '@type' => 'FAQPage', 'mainEntity' => $faqs->map(fn ($f) => ['@type' => 'Question', 'name' => $f->question, 'acceptedAnswer' => ['@type' => 'Answer', 'text' => strip_tags($f->answer)]])->values()->all()], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
    @endpush
    @endif
@endif
