{{-- 📴 صفحة "مفيش نت" (STEP 21b-2 — 01 §13، §25.4): بتتخزن في التطبيق وبتظهر لو النت فاصل. لوحدها (من غير ملفات من برا) --}}
@php
    $c = $site['contact'] ?? [];
    $phone = $c['phones'][0]['number'] ?? null;
    $color = $site['store']?->pwa_theme_color ?? '#e31e24';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex">
    <title>{{ t('pwa.offline_title', 'مفيش نت') }} — {{ $site['name'] }}</title>
    <style>
        body{margin:0;min-height:100vh;display:grid;place-items:center;font:17px/1.7 Cairo,Tahoma,sans-serif;background:#f6f7f9;color:#14161a;text-align:center;padding:24px;box-sizing:border-box}
        @media(prefers-color-scheme:dark){body{background:#0d0e10;color:#f2f2f3}.card{background:#17191c!important}}
        .card{background:#fff;border-radius:22px;padding:32px 24px;max-width:420px;box-shadow:0 14px 34px rgba(0,0,0,.08)}
        .ic{font-size:56px;line-height:1}
        h1{margin:12px 0 6px;font-size:24px}
        p{margin:0 0 18px;opacity:.75}
        a,button{display:block;width:100%;box-sizing:border-box;border:0;border-radius:14px;padding:13px;font:inherit;font-weight:800;margin-top:10px;text-decoration:none;cursor:pointer}
        .p{background:{{ $color }};color:#fff}
        .s{background:rgba(127,127,127,.14);color:inherit}
    </style>
</head>
<body>
    <div class="card">
        <div class="ic">📴</div>
        <h1>{{ t('pwa.offline_title', 'مفيش نت') }}</h1>
        <p>{{ t('pwa.offline_body', 'الموبايل مش متصل بالإنترنت دلوقتي. أول ما النت يرجع، دوس "جرّب تاني".') }}</p>
        <button class="p" type="button" onclick="location.reload()">{{ t('pwa.retry', 'جرّب تاني') }}</button>
        @if ($phone)
            <a class="s" href="tel:{{ preg_replace('/[^\d+]/', '', $phone) }}">📞 {{ t('pwa.call', 'اتصل بينا') }} <span dir="ltr">{{ $phone }}</span></a>
        @endif
    </div>
</body>
</html>
