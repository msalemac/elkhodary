{{-- العربيات اللي بتطابق سطر من تقرير التغطية (STEP 24) — كل سطر بيفتح التعديل --}}
<div style="display:grid;gap:6px">
    @forelse ($cars as $car)
        @php
            $miss = array_filter([
                empty($car->tire_sizes) ? 'مقاس كاوتش' : null,
                blank($car->nut_thread) ? 'سن صواميل' : null,
                (blank($car->bolt_pattern) || $car->center_bore === null) ? 'PCD/سنتر' : null,
            ]);
        @endphp
        <a href="{{ $editUrl($car) }}" target="_blank" style="display:flex;justify-content:space-between;gap:10px;padding:8px 12px;border-radius:10px;border:1px solid rgba(127,127,127,.25);text-decoration:none">
            <span><b>{{ $car->make?->label() }} {{ $car->model }}</b> · {{ $car->years() }} @if ($car->trim)· {{ $car->trim }}@endif
                <small style="opacity:.7">{{ $car->bolt_pattern ?: '—' }} · CB {{ $car->center_bore ?? '—' }} · {{ $car->tire_sizes ? implode('، ', $car->tire_sizes) : '' }}</small></span>
            <span style="white-space:nowrap">{!! $miss ? '🟡 ' . e(implode(' · ', $miss)) : '✅' !!} {{ $car->is_locked ? '🔒' : '' }}</span>
        </a>
    @empty
        <p>❌ مفيش ولا عربية بتطابق — راجع اسم الماركة وكلمة الموديل، أو <a href="{{ $createUrl }}" target="_blank" style="text-decoration:underline">ضيفها يدوي</a>.</p>
    @endforelse
</div>
