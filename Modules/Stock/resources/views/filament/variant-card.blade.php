{{-- 💳 بطاقة الصنف (P-4) — سري --}}
@php
    $d = $this->data();
    $q = fn ($v) => \Modules\Stock\Support\StockLedger::qty($v);
    $m = fn ($v) => $v === null ? '—' : number_format((float) $v, 2);
@endphp
<x-filament-panels::page>
    <div class="vc-wrap">
        <div class="vc-search">
            <input type="search" wire:model.live.debounce.300ms="search" placeholder="دوّر بكودنا أو كود التاجر أو الاسم…" class="vc-input">
            @if ($this->results())
                <div class="vc-results">
                    @foreach ($this->results() as $id => $label)
                        <button type="button" wire:click="pick({{ $id }})" wire:key="r-{{ $id }}">{{ $label }}</button>
                    @endforeach
                </div>
            @endif
        </div>

        @if (! $d)
            <x-filament::section><p class="vc-mute">اختار صنف من البحث فوق — أو افتحها من صفحة الصنف (زرار "💳 بطاقة الصنف").</p></x-filament::section>
        @else
            @php($v = $d['v']) @php($s = $d['stats'])
            <x-filament::section>
                <x-slot name="heading">{{ $v->sku }} — {{ $v->item?->title }}</x-slot>
                <x-slot name="description">{{ $v->label() }} · {{ $v->item?->category?->name }}@if ($v->supplier) · التاجر: {{ $v->supplier->name }}@endif @if ($v->supplier_code) (كوده: {{ $v->supplier_code }})@endif @if ($v->storageLocation) · المكان: {{ $v->storageLocation->name }}@endif</x-slot>
                <div class="vc-cards">
                    <div><b>{{ $q($v->stock_qty) }}</b><span>الرصيد</span></div>
                    <div><b>{{ $q($v->reserved_qty) }}</b><span>محجوز</span></div>
                    <div><b>{{ $q((float) $v->stock_qty - (float) $v->reserved_qty) }}</b><span>متاح</span></div>
                    <div class="{{ $d['alert'] ? 'vc-alert' : '' }}"><b>{{ $m($v->sale_price) }}</b><span>سعر البيع @if ($d['ratio'])({{ round($d['ratio'] * 100) }}% تكلفة)@endif</span></div>
                    <div><b>{{ $m($s->last_cost ?? null) }}</b><span>آخر تكلفة</span></div>
                    <div><b>{{ $m($s->avg_cost ?? null) }}</b><span>المتوسط</span></div>
                    <div><b>{{ $m($s->max_cost ?? null) }}</b><span>أعلى</span></div>
                    <div><b>{{ $m($s->min_cost ?? null) }}</b><span>أقل</span></div>
                </div>
                @if ($d['alert'])<p class="vc-alert-msg">⚠ التكلفة قرّبت من سعر البيع — راجع السعر.</p>@endif
                <div style="margin-top:.75rem;display:flex;gap:1rem;align-items:center">{{ $this->priceAction }}
                    @if ($v->item)<x-filament::link :href="\Modules\Catalog\Filament\Resources\Items\ItemResource::getUrl('edit', ['record' => $v->item_id])" icon="heroicon-m-pencil-square">افتح الصنف</x-filament::link>@endif
                </div>
            </x-filament::section>

            @if (count($d['trend']) >= 2)
                @php($cs = array_column($d['trend'], 'c')) @php($mn = min($cs)) @php($mx = max($cs)) @php($rg = max(1, $mx - $mn)) @php($n = count($cs))
                <x-filament::section>
                    <x-slot name="heading">اتجاه سعر الشراء (تكلفة الفردة الصافية)</x-slot>
                    <svg viewBox="0 0 600 160" class="vc-svg" preserveAspectRatio="none">
                        <polyline fill="none" stroke="currentColor" stroke-width="2.5" points="@foreach ($cs as $i => $c){{ round(20 + $i * 560 / ($n - 1), 1) }},{{ round(140 - ($c - $mn) * 120 / $rg, 1) }} @endforeach" />
                        @foreach ($cs as $i => $c)<circle cx="{{ round(20 + $i * 560 / ($n - 1), 1) }}" cy="{{ round(140 - ($c - $mn) * 120 / $rg, 1) }}" r="4" fill="currentColor"><title>{{ $d['trend'][$i]['d'] }}: {{ number_format($c, 2) }}</title></circle>@endforeach
                    </svg>
                    <div class="vc-mute vc-axis"><span>{{ $d['trend'][0]['d'] }}</span><span>من {{ number_format($mn, 2) }} لـ {{ number_format($mx, 2) }}</span><span>{{ end($d['trend'])['d'] }}</span></div>
                </x-filament::section>
            @endif

            <div class="vc-grid">
                <x-filament::section>
                    <x-slot name="heading">حركات الشراء والدفعات</x-slot>
                    <table class="vc-t"><thead><tr><th>التاريخ</th><th>المصدر</th><th>التاجر</th><th>الكمية</th><th>المتبقي</th><th>تكلفة الفردة</th></tr></thead><tbody>
                        @forelse ($d['purchases'] as $p)
                            <tr>
                                <td>{{ substr((string) $p->received_at, 0, 10) }}</td>
                                <td>@if ($p->invoice_id)<a class="vc-link" href="{{ \Modules\Stock\Filament\Resources\PurchaseInvoices\PurchaseInvoiceResource::getUrl('edit', ['record' => $p->invoice_id]) }}">{{ $p->number }}</a>@else{{ \Modules\Stock\Models\StockBatch::SOURCES[$p->source] ?? $p->source }}@endif</td>
                                <td>{{ $p->supplier ?? '—' }}</td>
                                <td>{{ $q($p->qty_in) }}</td><td>{{ $q($p->qty_left) }}</td><td>{{ $m($p->unit_cost) }}</td>
                            </tr>
                        @empty <tr><td colspan="6" class="vc-mute">لسه مفيش</td></tr>
                        @endforelse
                    </tbody></table>
                </x-filament::section>
                <x-filament::section>
                    <x-slot name="heading">أسعار البيع</x-slot>
                    <table class="vc-t"><thead><tr><th>التاريخ</th><th>السعر</th><th>مين</th><th>ليه</th></tr></thead><tbody>
                        @forelse ($d['prices'] as $p)
                            <tr><td>{{ substr((string) $p->created_at, 0, 16) }}</td><td><b>{{ $m($p->price) }}</b></td><td>{{ $p->user ?? '—' }}</td><td>{{ $p->reason ?? '—' }}</td></tr>
                        @empty <tr><td colspan="4" class="vc-mute">لسه مفيش سعر متسجّل</td></tr>
                        @endforelse
                    </tbody></table>
                </x-filament::section>
            </div>

            <x-filament::section collapsible>
                <x-slot name="heading">آخر الحركات</x-slot>
                <table class="vc-t"><thead><tr><th>إمتى</th><th>النوع</th><th>الكمية</th><th>التكلفة</th><th>ملاحظة</th><th>مين</th></tr></thead><tbody>
                    @forelse ($d['moves'] as $mv)
                        <tr>
                            <td>{{ $mv->created_at?->format('Y-m-d H:i') }}</td>
                            <td><x-filament::badge :color="\Modules\Stock\Models\StockMovement::TYPE_COLORS[$mv->type] ?? 'gray'">{{ \Modules\Stock\Models\StockMovement::TYPES[$mv->type] ?? $mv->type }}</x-filament::badge></td>
                            <td dir="ltr">{{ $q($mv->qty) }}</td><td>{{ $m($mv->unit_cost) }}</td><td>{{ $mv->note }}</td><td>{{ $mv->user?->name ?? '—' }}</td>
                        </tr>
                    @empty <tr><td colspan="6" class="vc-mute">لسه مفيش</td></tr>
                    @endforelse
                </tbody></table>
            </x-filament::section>
        @endif
    </div>

    <style>
        .vc-wrap{display:flex;flex-direction:column;gap:1rem;max-width:80rem;margin-inline:auto;width:100%}
        .vc-search{position:relative}
        .vc-input{width:100%;border-radius:.75rem;padding:.6rem .9rem;border:1px solid rgba(127,127,127,.3);background:transparent}
        .vc-results{position:absolute;inset-inline:0;top:calc(100% + 4px);z-index:20;background:#fff;border-radius:.75rem;box-shadow:0 10px 30px rgba(0,0,0,.15);overflow:hidden}
        .dark .vc-results{background:#18181b}
        .vc-results button{display:block;width:100%;text-align:start;padding:.55rem .9rem;font-size:.85rem;border-bottom:1px solid rgba(127,127,127,.15)}
        .vc-results button:hover{background:rgba(127,127,127,.1)}
        .vc-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(8rem,1fr));gap:.6rem}
        .vc-cards div{background:rgba(127,127,127,.08);border-radius:.75rem;padding:.55rem;display:grid;text-align:center}
        .vc-cards b{font-size:1.15rem}.vc-cards span{font-size:.75rem;opacity:.75}
        .vc-alert{outline:2px solid #dc2626}.vc-alert-msg{color:#dc2626;font-weight:700;margin-top:.6rem}
        .vc-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(24rem,1fr));gap:1rem}
        .vc-t{width:100%;font-size:.82rem;border-collapse:collapse}.vc-t th,.vc-t td{padding:.4rem;border-bottom:1px solid rgba(127,127,127,.15);text-align:start}
        .vc-mute{opacity:.6}.vc-link{color:var(--primary-600,#dc2626);font-weight:700}
        .vc-svg{width:100%;height:160px;color:var(--primary-600,#dc2626)}.vc-axis{display:flex;justify-content:space-between;font-size:.75rem}
    </style>
</x-filament-panels::page>
