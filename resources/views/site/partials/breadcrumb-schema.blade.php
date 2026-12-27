{{-- مسار الصفحة لجوجل (BreadcrumbList) — $crumbs = [[الاسم, الرابط أو null], …] (الأخير = الصفحة نفسها)
     FIX-92: المصفوفة بتتحسب في بلوك PHP لوحده — Blade كان بيقرا كلمة context اللي قبلها علامة @ كأمر بتاعه ويطلّع كود PHP خام في الـ JSON --}}
@php
    $bcLd = [
        '@' . 'context' => 'https://schema.org',
        '@type' => 'BreadcrumbList',
        'itemListElement' => collect($crumbs)->values()->map(fn ($c, $i) => array_filter([
            '@type' => 'ListItem', 'position' => $i + 1, 'name' => $c[0], 'item' => $c[1] ?? ($current ?? \Modules\System\Support\Canonical::url()),
        ]))->all(),
    ];
@endphp
@push('schema')
    <script type="application/ld+json">{!! json_encode($bcLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>
@endpush
