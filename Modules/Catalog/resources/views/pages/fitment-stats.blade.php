{{-- 📊 إحصائيات البحث (STEP 26) --}}
@php
    $s = $this->stats();
    $modes = ['car' => 'بالعربية', 'tire' => 'بمقاس الكاوتش', 'rim' => 'بالجنط', 'check' => '"هيركب؟" في صفحة الطقم'];
@endphp
<x-filament-panels::page>
    <div class="fs-wrap">
        <div class="fs-filters">
            <label>الفترة
                <select wire:model.live="days" class="fi-select-input">
                    @foreach ([7 => 'آخر 7 أيام', 30 => 'آخر 30 يوم', 90 => 'آخر 3 شهور', 365 => 'آخر سنة'] as $d => $l)<option value="{{ $d }}">{{ $l }}</option>@endforeach
                </select>
            </label>
            <label class="fs-chk"><input type="checkbox" wire:model.live="staff" class="fi-checkbox-input"> احسب بحث الموظفين كمان</label>
        </div>

        <div class="fs-cards">
            <x-filament::section compact><div class="fs-num">{{ number_format($s['total']) }}</div><div>عملية بحث</div></x-filament::section>
            <x-filament::section compact><div class="fs-num">{{ number_format($s['visitors']) }}</div><div>زائر (تقريبًا)</div></x-filament::section>
            <x-filament::section compact><div class="fs-num fs-red">{{ number_format($s['empty']) }}</div><div>ملقوش حاجة</div></x-filament::section>
            @foreach ($modes as $m => $l)
                <x-filament::section compact><div class="fs-num">{{ number_format($s['byMode'][$m] ?? 0) }}</div><div>{{ $l }}</div></x-filament::section>
            @endforeach
        </div>

        <div class="fs-grid">
            <x-filament::section>
                <x-slot name="heading">🛒 اشتري ده — بحث ملقاش حاجة</x-slot>
                <x-slot name="description">عربيات ومقاسات الناس دوّرت عليها والمخزن فاضي</x-slot>
                @forelse ($s['missing'] as $r)
                    <div class="fs-row"><span>{{ $r['label'] }}</span><b>{{ $r['n'] }}</b></div>
                @empty <p class="fs-mute">مفيش — كل اللي اتدوّر عليه كان ليه حاجة 👌</p>
                @endforelse
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">🚗 أكتر العربيات</x-slot>
                @forelse ($s['cars'] as $r)
                    <div class="fs-row"><span>{{ $r['label'] }}</span><b>{{ $r['n'] }}@if ($r['empty']) <small class="fs-red">({{ $r['empty'] }} فاضي)</small>@endif</b></div>
                @empty <p class="fs-mute">لسه مفيش بحث</p>
                @endforelse
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">🛞 أكتر مقاسات الكاوتش</x-slot>
                @forelse ($s['sizes'] as $r)
                    <div class="fs-row"><span dir="ltr">{{ $r['label'] }}</span><b>{{ $r['n'] }}@if ($r['empty']) <small class="fs-red">({{ $r['empty'] }} فاضي)</small>@endif</b></div>
                @empty <p class="fs-mute">لسه مفيش بحث</p>
                @endforelse
            </x-filament::section>

            <x-filament::section>
                <x-slot name="heading">⭕ أقطار الجنوط</x-slot>
                @forelse ($s['rims'] as $d => $n)
                    <div class="fs-row"><span>{{ $d }}"</span><b>{{ $n }}</b></div>
                @empty <p class="fs-mute">لسه مفيش بحث</p>
                @endforelse
            </x-filament::section>
        </div>
    </div>

    {{-- 🔎 بحث الموقع (CLOSE-3) --}}
    @php($kinds = ['code' => 'بالكود', 'supplier' => 'كود تاجر', 'size' => 'مقاس كاوتش', 'pcd' => 'PCD', 'rim' => 'قطر جنط', 'name' => 'بالاسم'])
    <div class="fs-wrap" style="margin-top:1.5rem">
        <h2 class="fs-h2">🔎 بحث الموقع</h2>
        <div class="fs-cards">
            <x-filament::section compact><div class="fs-num">{{ number_format($s['siteTotal']) }}</div><div>بحث</div></x-filament::section>
            <x-filament::section compact><div class="fs-num fs-red">{{ number_format($s['siteEmpty']) }}</div><div>من غير نتيجة</div></x-filament::section>
            @foreach ($kinds as $k => $l)
                @if ($s['siteKinds'][$k] ?? 0)<x-filament::section compact><div class="fs-num">{{ number_format($s['siteKinds'][$k]) }}</div><div>{{ $l }}</div></x-filament::section>@endif
            @endforeach
        </div>
        <div class="fs-grid">
            <x-filament::section>
                <x-slot name="heading">من غير نتيجة</x-slot>
                <x-slot name="description">ضيفها كمرادف (السيو ← مرادفات البحث) أو اشتريها</x-slot>
                @forelse ($s['siteNone'] as $r)
                    <div class="fs-row"><span dir="auto">{{ $r['label'] }}</span><b>{{ $r['n'] }}</b></div>
                @empty <p class="fs-mute">مفيش 👌</p>
                @endforelse
            </x-filament::section>
            <x-filament::section>
                <x-slot name="heading">أكتر كلمات</x-slot>
                @forelse ($s['siteTop'] as $r)
                    <div class="fs-row"><span dir="auto">{{ $r['label'] }}</span><b>{{ $r['n'] }}@if ($r['empty']) <small class="fs-red">({{ $r['empty'] }} فاضي)</small>@endif</b></div>
                @empty <p class="fs-mute">لسه مفيش بحث</p>
                @endforelse
            </x-filament::section>
        </div>
    </div>

    <style>
        .fs-h2{font-size:1.15rem;font-weight:800}
        .fs-wrap{display:flex;flex-direction:column;gap:1rem}
        .fs-filters{display:flex;flex-wrap:wrap;gap:1rem;align-items:end}.fs-filters label{display:grid;gap:.25rem;font-size:.875rem;font-weight:600}
        .fs-filters select{border-radius:.5rem;padding:.4rem .75rem;border:1px solid rgba(0,0,0,.15);background:transparent}
        .fs-chk{display:flex!important;align-items:center;gap:.5rem}
        .fs-cards{display:grid;grid-template-columns:repeat(auto-fit,minmax(9rem,1fr));gap:.75rem;text-align:center;font-size:.85rem}
        .fs-num{font-size:1.6rem;font-weight:800}.fs-red{color:#dc2626}.fs-mute{opacity:.6;font-size:.875rem}
        .fs-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(20rem,1fr));gap:1rem}
        .fs-row{display:flex;justify-content:space-between;gap:1rem;padding:.4rem 0;border-bottom:1px dashed rgba(0,0,0,.08);font-size:.9rem}
        .dark .fs-row{border-color:rgba(255,255,255,.08)}
    </style>
</x-filament-panels::page>
