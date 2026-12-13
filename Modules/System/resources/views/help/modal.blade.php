{{-- محتوى الشرح (جوه مودال Filament) — ستايل inline عشان ما يعتمدش على CSS الموقع --}}
@php($body = $audience === 'customer' ? ($h['body_customer'] ?: $h['short']) : ($h['body_staff'] ?: $h['short']))
<div dir="rtl" style="display:flex;flex-direction:column;gap:1rem;line-height:1.9;font-size:.95rem">
    @if ($h['image'] ?? null)
        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($h['image']) }}" alt=""
             style="width:100%;border-radius:.75rem;border:1px solid rgba(127,127,127,.2)">
    @endif

    @if ($body)
        <div>{{ \Modules\System\Support\Help::html($body) }}</div>
    @endif

    @if (! empty($h['examples_ok']))
        <div style="border-radius:.75rem;padding:.75rem 1rem;background:rgba(22,163,74,.08);border:1px solid rgba(22,163,74,.25)">
            <div style="font-weight:700;color:#16a34a;margin-bottom:.35rem">✅ صح</div>
            @foreach ($h['examples_ok'] as $ex)
                <div>• {{ $ex }}</div>
            @endforeach
        </div>
    @endif

    @if (! empty($h['examples_bad']))
        <div style="border-radius:.75rem;padding:.75rem 1rem;background:rgba(220,38,38,.08);border:1px solid rgba(220,38,38,.25)">
            <div style="font-weight:700;color:#dc2626;margin-bottom:.35rem">❌ غلط</div>
            @foreach ($h['examples_bad'] as $ex)
                <div>• {{ $ex }}</div>
            @endforeach
        </div>
    @endif

    @include('system::help.feedback', ['key' => $h['key'] ?? null, 'audience' => $audience])
</div>
