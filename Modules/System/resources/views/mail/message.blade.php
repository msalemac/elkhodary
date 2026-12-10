{{-- قالب الإيميلات: RTL · جداول + CSS inline (عشان Gmail/Outlook) · الألوان واللوجو من اللوحة --}}
@php($p = $brand['primary'])
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="color-scheme" content="light">
<title>{{ $subjectLine }}</title>
</head>
<body style="margin:0;padding:0;background:#f3f4f6;direction:rtl;text-align:right;font-family:Tahoma,'Segoe UI',Arial,sans-serif;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f3f4f6;padding:24px 12px;">
<tr><td align="center">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" dir="rtl" style="max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;border:1px solid #e5e7eb;">

    {{-- الهيدر --}}
    <tr><td style="background:{{ $brand['secondary'] }};padding:20px 24px;text-align:center;border-bottom:4px solid {{ $p }};">
        @if ($brand['logo_url'])
            <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['name'] }}" height="56" style="height:56px;max-width:220px;display:inline-block;border:0;">
        @else
            <span style="color:#ffffff;font-size:22px;font-weight:bold;">{{ $brand['name'] }}</span>
        @endif
    </td></tr>

    {{-- المحتوى --}}
    <tr><td dir="rtl" style="padding:28px 24px 8px;text-align:right;color:#111827;">
        <h1 style="margin:0 0 16px;font-size:20px;line-height:1.6;color:{{ $brand['secondary'] }};">{{ $heading }}</h1>
        @foreach ($lines as $line)
            <p style="margin:0 0 12px;font-size:15px;line-height:1.9;color:#374151;">{{ $line }}</p>
        @endforeach

        @if ($actionText && $actionUrl)
            <table role="presentation" cellpadding="0" cellspacing="0" style="margin:20px 0 8px;">
            <tr><td style="background:{{ $p }};border-radius:8px;">
                <a href="{{ $actionUrl }}" style="display:inline-block;padding:12px 28px;color:#ffffff;font-size:15px;font-weight:bold;text-decoration:none;">{{ $actionText }}</a>
            </td></tr>
            </table>
        @endif
    </td></tr>

    {{-- الفوتر --}}
    <tr><td dir="rtl" style="padding:16px 24px 24px;text-align:center;color:#6b7280;font-size:12px;line-height:1.8;border-top:1px solid #f3f4f6;">
        <strong style="color:#374151;">{{ $brand['name'] }}</strong>
        @if ($brand['tagline']) — {{ $brand['tagline'] }} @endif
        <br>
        @if ($brand['address']){{ $brand['address'] }}<br>@endif
        @if ($brand['phones'])<span dir="ltr">{{ implode(' · ', $brand['phones']) }}</span><br>@endif
        <a href="{{ $brand['url'] }}" style="color:{{ $p }};text-decoration:none;">{{ preg_replace('#^https?://#', '', $brand['url']) }}</a>
        <br><span style="color:#9ca3af;">{{ t('mail.footer_note', 'الرسالة دي اتبعتت أوتوماتيك — من فضلك ما تردش عليها لو مفيش عنوان رد.') }}</span>
    </td></tr>

</table>
</td></tr>
</table>
</body>
</html>
