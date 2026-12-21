{{-- 📊 جسم التقرير (R-1) — نفس الـ view للوحة وللطباعة · $data · $compare · $period --}}
@php
    $fmtv = fn ($v, $f = 'int') => \Modules\Reports\Support\Fmt::v($v, $f);
    $tables = array_values(array_filter((array) ($data['tables'] ?? []), fn ($t) => ! empty($t['rows']) || ! empty($t['always'])));
@endphp
<style>
    .rpt{display:flex;flex-direction:column;gap:1rem}
    .rpt-kpis{display:grid;grid-template-columns:repeat(auto-fill,minmax(11rem,1fr));gap:.75rem}
    .rpt-k{border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.8rem 1rem}
    .rpt-k b{display:block;font-size:1.6rem;font-weight:800;line-height:1.2}
    .rpt-k span{opacity:.7;font-size:.9rem}.rpt-k .rpt-up span,.rpt-k .rpt-down span{opacity:1}
    .rpt-k small{display:block;margin-top:.25rem;font-size:.8rem}
    .rpt-up{color:#15803d}.rpt-down{color:#b91c1c}.dark .rpt-up{color:#4ade80}.dark .rpt-down{color:#f87171}.rpt-flat{opacity:.6}
    .rpt-box{border:1px solid rgba(127,127,127,.25);border-radius:.75rem;padding:.9rem 1rem}
    .rpt-box h3{font-weight:800;margin:0 0 .35rem;font-size:1.05rem}
    .rpt-note{opacity:.7;font-size:.85rem;margin:0 0 .5rem}
    .rpt-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(100%,26rem),1fr));gap:1rem}
    .rpt table{width:100%;border-collapse:collapse;font-size:.9rem}
    .rpt th{text-align:start;font-weight:700;opacity:.75;padding:.4rem .35rem;border-bottom:1px solid rgba(127,127,127,.3)}
    .rpt td{padding:.4rem .35rem;border-bottom:1px solid rgba(127,127,127,.12);vertical-align:middle}
    .rpt td.num{white-space:nowrap;font-variant-numeric:tabular-nums}
    .rpt .bar{height:.45rem;border-radius:1rem;background:#dc2626;opacity:.75;min-width:2px}
    .rpt-legend{display:flex;gap:1rem;font-size:.8rem;opacity:.75;margin-bottom:.25rem}
    .rpt-legend i{display:inline-block;width:.8rem;height:.5rem;border-radius:2px;background:#dc2626;margin-inline-end:.3rem}
    .rpt-legend i.prev{background:none;border-top:2px dashed currentColor;height:0;vertical-align:middle}
    .rpt-empty{opacity:.6;text-align:center;padding:1.5rem}
</style>
<div class="rpt">
    @if (! empty($data['kpis']))
        <div class="rpt-kpis">
            @foreach ($data['kpis'] as $k)
                @php
                    $f = $k['fmt'] ?? 'int';
                    $ch = ($compare && array_key_exists('prev', $k) && is_numeric($k['value'] ?? null)) ? \Modules\Reports\Support\Report::change($k['value'], $k['prev']) : null;
                    $better = $k['better'] ?? 'up';
                    $cls = $ch === null || $ch == 0 || $better === 'none' ? 'rpt-flat' : ((($ch > 0) === ($better === 'up')) ? 'rpt-up' : 'rpt-down');
                @endphp
                <div class="rpt-k" @if (! empty($k['hint'])) title="{{ $k['hint'] }}" @endif>
                    <span>{{ $k['label'] }}</span>
                    <b>{{ $fmtv($k['value'] ?? null, $f) }}</b>
                    @if ($compare && array_key_exists('prev', $k))
                        <small class="{{ $cls }}">
                            @if ($ch !== null){{ $ch > 0 ? '▲' : ($ch < 0 ? '▼' : '■') }} {{ $fmtv(abs($ch), 'pct') }} @endif
                            <span style="font-weight:600">· قبلها {{ $fmtv($k['prev'], $f) }}</span>
                        </small>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if (! empty($data['chart']['labels']) && array_sum(array_map(fn ($s) => array_sum($s['values'] ?? []), $data['chart']['series'] ?? [])) > 0)
        @php
            $series = $data['chart']['series'];
        @endphp
        <div class="rpt-box">
            <h3>{{ $data['chart']['title'] ?? '' }}</h3>
            <div class="rpt-legend"><span><i></i>{{ $series[0]['name'] ?? 'الفترة دي' }}</span>@if ($compare && isset($series[1]))<span><i class="prev"></i>{{ $series[1]['name'] }}</span>@endif</div>
            {{ \Modules\Reports\Support\Svg::bars($data['chart']['labels'], $series[0]['values'] ?? [], $compare ? ($series[1]['values'] ?? null) : null) }}
        </div>
    @endif

    @if ($tables)
        <div class="rpt-grid">
            @foreach ($tables as $t)
                @php
                    $cols = (array) $t['columns'];
                    $barCol = $t['bar'] ?? null;
                    $max = $barCol ? max(1, ...array_map(fn ($r) => (float) ($r[$barCol] ?? 0), $t['rows'] ?: [['x' => 0]])) : 1;
                @endphp
                <div class="rpt-box">
                    <h3>{{ $t['title'] }}</h3>
                    @if (! empty($t['note']))<p class="rpt-note">{{ $t['note'] }}</p>@endif
                    @if (empty($t['rows']))
                        <div class="rpt-empty">مفيش بيانات في الفترة دي</div>
                    @else
                        <table>
                            <thead><tr>@foreach ($cols as $c => $label)<th>{{ $label }}</th>@endforeach @if ($barCol)<th style="width:28%"></th>@endif</tr></thead>
                            <tbody>
                                @foreach ($t['rows'] as $row)
                                    <tr>
                                        @foreach ($cols as $c => $label)
                                            @php
                                                $v = $row[$c] ?? null;
                                            @endphp
                                            <td @class(['num' => is_numeric($v)])>{{ is_numeric($v) ? $fmtv($v, $t['fmt'][$c] ?? 'int') : ($v ?? '—') }}</td>
                                        @endforeach
                                        @if ($barCol)<td><div class="bar" style="width:{{ round((float) ($row[$barCol] ?? 0) / $max * 100, 1) }}%"></div></td>@endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </div>
            @endforeach
        </div>
    @endif

    @if (empty($data['kpis']) && empty($tables))
        <div class="rpt-box rpt-empty">مفيش بيانات في الفترة دي — جرّب فترة أطول، أو ضيف بيانات تجريبية من النظام ← بيانات تجريبية.</div>
    @endif
</div>
