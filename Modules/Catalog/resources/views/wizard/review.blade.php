{{-- ملخص الـ Wizard (الخطوة الأخيرة) — ستايل inline عشان ما يعتمدش على CSS الموقع --}}
<div dir="rtl" style="border:1px solid rgba(127,127,127,.25);border-radius:.9rem;overflow:hidden">
    @foreach ($rows as $label => $value)
        <div style="display:flex;gap:1rem;padding:.6rem 1rem;{{ $loop->odd ? 'background:rgba(127,127,127,.06)' : '' }}">
            <div style="min-width:9rem;opacity:.7">{{ $label }}</div>
            <div style="font-weight:600;{{ str_starts_with((string) $value, '⚠') ? 'color:#dc2626' : '' }}">{{ $value }}</div>
        </div>
    @endforeach
</div>
