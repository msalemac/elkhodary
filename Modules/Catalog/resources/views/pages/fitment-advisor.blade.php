{{-- 🧭 مستشار المقاسات (STEP 26) — النتيجة + الكمية والمكان والحالة · علّم وابعت واتساب --}}
@php
    $r = $this->result();
    $kinds = ['rims' => 'الجنوط', 'tires' => 'الكاوتش'];
    $ranks = ['direct' => ['يركب مباشرة', 'success'], 'alt' => ['بديل مناسب', 'info'], 'addon' => ['بإضافة', 'warning'], 'confirm' => ['محتاج تأكيد', 'gray']];
    $car = $this->selectedCar();
@endphp
<x-filament-panels::page>
    <div class="fa-wrap">
        {{ $this->form }}

        @if ($r)
            <x-filament::section>
                <x-slot name="heading">{{ $car ? $car->label() : 'مقاس ' . implode('/', array_slice($r['size'] ?? [], 0, 2)) . ' R' . ($r['size'][2] ?? '') }}</x-slot>
                <x-slot name="description">{{ $r['summary'] ?? '' }}</x-slot>

                @if ($car && ($o = $r['original'] ?? null))
                    <div class="fa-orig">
                        @foreach (['pcd' => 'PCD', 'cb' => 'CB', 'offset' => 'الأوفست', 'oe' => 'الجنط الأصلي', 'tires' => 'الكاوتش الأصلي', 'thread' => 'الصامولة', 'seat' => 'القاعدة'] as $k => $lbl)
                            @php($v = is_array($o[$k] ?? null) ? implode('، ', $o[$k]) : ($o[$k] ?? null))
                            @if (filled($v))<span><b>{{ $lbl }}:</b> {{ $v }}</span>@endif
                        @endforeach
                        @if ($o['tpms'] ?? false)<span><b>TPMS</b> ✔</span>@endif
                    </div>
                @endif

                @foreach ($kinds as $kind => $kindLabel)
                    @php($groups = $r['groups'][$kind] ?? [])
                    @if (collect($groups)->flatten(1)->isNotEmpty())
                        <h3 class="fa-h">{{ $kindLabel }}</h3>
                        <div class="fa-table">
                            <table>
                                <thead><tr><th></th><th>الطقم</th><th>الدرجة</th><th>الكمية</th><th>المكان</th><th>الحالة</th><th>ملاحظات</th></tr></thead>
                                <tbody>
                                @foreach ($ranks as $st => [$stLabel, $color])
                                    @foreach ($groups[$st] ?? [] as $row)
                                        @php($id = $row['id']) @php($s = $r['stock'][$id] ?? null)
                                        <tr wire:key="fa-{{ $kind }}-{{ $id }}">
                                            <td><input type="checkbox" wire:model.live="picked" value="{{ $id }}" class="fi-checkbox-input"></td>
                                            <td><a href="{{ $row['card']['url'] }}" target="_blank" class="fa-link">{{ $row['card']['title'] }}</a><br><small>{{ $row['card']['code'] }}</small></td>
                                            <td><x-filament::badge :color="$color">{{ $stLabel }}</x-filament::badge></td>
                                            <td>{{ $s['qty'] ?? '0' }}</td>
                                            <td>{{ $s['places'] ?? '—' }}</td>
                                            <td>
                                                @if (($r['status'][$id] ?? '') === 'reserved')<x-filament::badge color="warning">محجوز</x-filament::badge>
                                                @else<x-filament::badge color="success">متاح</x-filament::badge>@endif
                                            </td>
                                            <td class="fa-notes">{{-- needs = بيانات للإضافات (['ring', 73.1, 67.1]) · الملاحظات فيها نفس المعنى بالكلام --}}{{ implode(' · ', $row['notes'] ?? []) }}@if ($row['inspect'] ?? false) · 🔍 يحتاج فحص@endif</td>
                                        </tr>
                                    @endforeach
                                @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                @endforeach

                @if (! empty($r['addons']))
                    <h3 class="fa-h">إضافات محتاجها</h3>
                    <ul class="fa-list">
                        @foreach ($r['addons'] as $a)
                            <li><b>{{ $a['title'] }}</b> — {{ $a['why'] ?? '' }}
                                @if ($a['card'] ?? null) ← <a class="fa-link" href="{{ $a['card']['url'] }}" target="_blank">{{ $a['card']['code'] }}</a>@else <x-filament::badge color="danger">مش في المخزن</x-filament::badge>@endif
                            </li>
                        @endforeach
                    </ul>
                @endif

                @if (! Modules\Catalog\Support\Fitment\Engine::available($r['groups'] ?? []))
                    <p class="fa-empty">@if (collect($r['groups'] ?? [])->flatMap(fn ($g) => $g['confirm'] ?? [])->isNotEmpty())مفيش حاجة تركب أكيد — اللي فوق "محتاج تأكيد" بالمعاينة أو بقياس العربية.@else مفيش حاجة متاحة دلوقتي — سجّل طلب "بلّغني" للعميل من صفحة طلبات الإبلاغ، أو اقترح عليه مقاس تاني.@endif</p>
                @endif
            </x-filament::section>

            <div class="fa-bar">
                <span>معلّم: <b>{{ count($picked) }}</b></span>
                <x-filament::button wire:click="sendWhatsApp" color="success" icon="heroicon-o-chat-bubble-left-right" :disabled="! $picked">
                    ابعت النتيجة واتساب
                </x-filament::button>
            </div>
        @endif
    </div>

    <style>
        .fa-wrap{max-width:80rem;margin-inline:auto;display:flex;flex-direction:column;gap:1rem;width:100%}
        .fa-orig{display:flex;flex-wrap:wrap;gap:.5rem 1rem;font-size:.875rem;margin-bottom:.75rem}
        .fa-h{font-weight:800;margin:1rem 0 .5rem}
        .fa-table{overflow-x:auto}.fa-table table{width:100%;font-size:.875rem;border-collapse:collapse}
        .fa-table th,.fa-table td{padding:.5rem;border-bottom:1px solid rgba(0,0,0,.06);text-align:start;vertical-align:top}
        .dark .fa-table th,.dark .fa-table td{border-color:rgba(255,255,255,.08)}
        .fa-table td:nth-child(3),.fa-table td:nth-child(6),.fa-table td:nth-child(4){white-space:nowrap}
        .fa-table .fi-badge{white-space:nowrap;max-width:none}
        .fa-link{color:var(--primary-600,#dc2626);font-weight:700}.fa-notes{font-size:.8rem;opacity:.8;max-width:22rem}
        .fa-list{list-style:disc;padding-inline-start:1.25rem;font-size:.875rem;display:grid;gap:.35rem}
        .fa-empty{font-weight:700;color:#b45309;margin-top:1rem}
        .fa-bar{display:flex;gap:.75rem;align-items:center;justify-content:space-between;position:sticky;bottom:0;z-index:20;padding:.75rem;
            background:rgba(249,250,251,.92);backdrop-filter:blur(8px);border-top:1px solid rgba(0,0,0,.06)}
        .dark .fa-bar{background:rgba(3,7,18,.92);border-color:rgba(255,255,255,.08)}
    </style>
</x-filament-panels::page>
