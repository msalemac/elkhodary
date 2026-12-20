{{-- 🧾 عرض البيعة (P-5) — التكلفة بتظهر بس للي عنده صلاحية بطاقة الصنف --}}
@php
    $s = $this->record->load(['lines.variant.item', 'returns.lines', 'customer', 'user', 'inquiry']);
    $q = fn ($v) => \Modules\Stock\Support\StockLedger::qty($v);
    $m = fn ($v) => $v === null ? '—' : number_format((float) $v, 2);
    $showCost = \Modules\System\Support\Fields::can('cost');      // F-1
    $showProfit = \Modules\System\Support\Fields::can('profit');
    $method = rescue(fn () => app(\Modules\Stock\Settings\FinanceSettings::class)->cost_method, 'avg', false);
    $costOf = fn ($l) => ['avg' => $l->cost_avg, 'fifo' => $l->cost_fifo, 'last' => $l->cost_last][$method] ?? $l->cost_avg;
@endphp
<x-filament-panels::page>
    <x-filament::section>
        <div class="sv-cards">
            <div><b>{{ $s->sale_date?->format('Y-m-d H:i') }}</b><span>التاريخ</span></div>
            <div><b>{{ $s->customer?->name ?? '—' }}</b><span>{{ $s->customer?->phone ?? 'العميل' }}</span></div>
            <div><b>{{ \Modules\Stock\Models\Sale::PAYMENTS[$s->payment_method] ?? $s->payment_method }}</b><span>الدفع</span></div>
            <div><b>{{ $m($s->total) }}</b><span>الإجمالي @if ((float) $s->discount_amount)(خصم {{ $m($s->discount_amount) }})@endif</span></div>
            <div><b>{{ (float) $s->returned_amount ? $m($s->returned_amount) : '—' }}</b><span>مرتجع</span></div>
            <div><b><x-filament::badge :color="\Modules\Stock\Models\Sale::STATUS_COLORS[$s->status] ?? 'gray'">{{ \Modules\Stock\Models\Sale::STATUSES[$s->status] ?? $s->status }}</x-filament::badge></b><span>{{ $s->user?->name }}</span></div>
        </div>
        @if ($s->inquiry)<p class="sv-mute">من استفسار: {{ $s->inquiry->name }} — {{ $s->inquiry->subject }}</p>@endif
        @if ($s->notes)<p class="sv-mute">{{ $s->notes }}</p>@endif
    </x-filament::section>

    <x-filament::section>
        <x-slot name="heading">السطور</x-slot>
        <table class="sv-t">
            <thead><tr><th>الصنف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th><th>مرتجع</th>
                @if ($showCost)<th>التكلفة (متوسط · FIFO · آخر)</th>@endif @if ($showProfit)<th>الربح ({{ ['avg' => 'متوسط', 'fifo' => 'FIFO', 'last' => 'آخر سعر'][$method] ?? $method }})</th>@endif</tr></thead>
            <tbody>
            @foreach ($s->lines as $l)
                @php($cost = $costOf($l))
                <tr>
                    <td><b>{{ $l->variant?->sku }}</b> — {{ $l->variant?->item?->title }}</td>
                    <td>{{ $q($l->qty) }} {{ $l->unit_name }}</td>
                    <td>{{ $m($l->unit_price) }}</td>
                    <td>{{ $m($l->line_total) }}</td>
                    <td>{{ (float) $l->returned_qty ? $q($l->returned_qty) : '—' }}</td>
                    @if ($showCost)
                        <td dir="ltr">{{ $m($l->cost_avg) }} · {{ $m($l->cost_fifo) }} · {{ $m($l->cost_last) }}</td>
                    @endif
                    @if ($showProfit)
                        <td>{{ $cost !== null ? $m(($l->netBasePrice() - (float) $cost) * $l->remaining()) : '—' }}</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
    </x-filament::section>

    @if ($s->returns->isNotEmpty())
        <x-filament::section>
            <x-slot name="heading">المرتجعات</x-slot>
            <table class="sv-t"><thead><tr><th>رقم</th><th>التاريخ</th><th>المبلغ</th><th>السبب</th></tr></thead><tbody>
                @foreach ($s->returns as $r)
                    <tr><td><b>{{ $r->number }}</b></td><td>{{ $r->return_date?->format('Y-m-d H:i') }}</td><td>{{ $m($r->amount) }}</td><td>{{ $r->reason ?? '—' }}</td></tr>
                @endforeach
            </tbody></table>
        </x-filament::section>
    @endif

    <style>
        .sv-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.6rem}
        .sv-cards div{background:rgba(127,127,127,.08);border-radius:.75rem;padding:.55rem;display:grid;text-align:center;gap:.2rem}
        .sv-cards span{font-size:.75rem;opacity:.75}.sv-mute{opacity:.7;font-size:.85rem;margin-top:.6rem}
        .sv-t{width:100%;font-size:.85rem;border-collapse:collapse}.sv-t th,.sv-t td{padding:.45rem;border-bottom:1px solid rgba(127,127,127,.15);text-align:start}
    </style>
</x-filament-panels::page>
