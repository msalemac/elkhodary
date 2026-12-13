<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $title }} — {{ $period->label() }}</title>
    <style>
        body{font-family:"Segoe UI",Tahoma,"Noto Naskh Arabic",Arial,sans-serif;color:#18181b;margin:0;padding:24px;background:#fff}
        .head{display:flex;justify-content:space-between;align-items:flex-start;gap:16px;border-bottom:3px solid #dc2626;padding-bottom:12px;margin-bottom:16px}
        .head h1{margin:0 0 4px;font-size:22px}.head p{margin:2px 0;color:#52525b;font-size:13px}
        .head img{max-height:56px}
        .tools{margin-bottom:12px}.tools button{font:inherit;padding:8px 16px;border-radius:8px;border:1px solid #d4d4d8;background:#dc2626;color:#fff;cursor:pointer}
        .rpt-box,.rpt-k{break-inside:avoid}
        @media print{.tools{display:none}body{padding:0}@page{size:A4;margin:12mm}}
    </style>
</head>
<body>
    <div class="tools"><button onclick="window.print()">🖨 اطبع / احفظ PDF</button></div>
    <div class="head">
        <div>
            <h1>{{ $title }}</h1>
            <p>الفترة: {{ $period->label() }} ({{ $period->days() }} يوم)@if ($compare) · مقارنة بـ {{ $period->previous()->label() }}@endif</p>
            @foreach ($filters as $k => $v)<p>{{ $k }}: {{ $v }}</p>@endforeach
            <p>اتطبع: {{ now()->format('Y-m-d H:i') }} · {{ auth()->user()?->name }}</p>
        </div>
        <div style="text-align:left">@if ($logo)<img src="{{ $logo }}" alt="">@endif<p>{{ $siteName }}</p></div>
    </div>
    @include('reports::partials.body', ['data' => $data, 'compare' => $compare, 'period' => $period])
    <script>window.addEventListener('load', () => setTimeout(() => window.print(), 400));</script>
</body>
</html>
