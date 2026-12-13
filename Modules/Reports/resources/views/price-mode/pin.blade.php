{{-- 🔒 صفحة رمز وضع الأسعار (R-4) — من غير كلمة Password · noindex --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>🔒</title>
    <link rel="stylesheet" href="{{ asset('css/price-mode.css') }}?v={{ @filemtime(public_path('css/price-mode.css')) }}">
</head>
<body class="pm-page">
    <form class="pm-card" method="post" action="{{ route('price-mode.start') }}" autocomplete="off">
        @csrf
        <input type="hidden" name="back" value="{{ $back }}">
        <div class="pm-ic">🔒</div>
        @if ($active)
            <p class="pm-ok">إنت في وضع الأسعار بالفعل.</p>
            <a class="pm-btn" href="{{ $back }}">ارجع للصفحة</a>
            <a class="pm-link" href="{{ route('price-mode.end', ['back' => $back]) }}">خروج</a>
        @elseif (! $device)
            <p class="pm-err">الجهاز ده مش من أجهزة المعرض.</p>
            <a class="pm-link" href="{{ $back }}">رجوع</a>
        @else
            @if ($error)<p class="pm-err" role="alert">{{ $error }}</p>@endif
            <input class="pm-pin" name="pin" type="password" inputmode="numeric" pattern="[0-9]*" minlength="4" maxlength="8" required autofocus
                   aria-label="الرمز" placeholder="• • • •" @disabled($locked > 0)>
            <button class="pm-btn" type="submit" @disabled($locked > 0)>دخول</button>
            <a class="pm-link" href="{{ $back }}">رجوع</a>
        @endif
    </form>
</body>
</html>
