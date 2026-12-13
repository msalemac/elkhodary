{{-- 🗂 لوحة الاستفسارات (CLOSE-2) — السحب بـ HTML5 drag & drop + $wire.move() · على الموبايل: قايمة "انقل لـ" في كل كارت --}}
@php
    $cols = $this->columns();
    $st = $this->stats();
    $pageNames = ['item' => 'صفحة طقم', 'category' => 'قسم', 'home' => 'الرئيسية', 'fitment' => 'اختار لعربيتك', 'contact' => 'تواصل', 'other' => 'صفحات تانية'];
@endphp
<x-filament-panels::page>
    <div class="ib-top">
        <div class="ib-stats">
            <div><b>{{ $st['total'] }}</b><span>استفسار (30 يوم)</span></div>
            <div><b>{{ $st['won'] }}</b><span>اتباع</span></div>
            <div><b>{{ $st['lost'] }}</b><span>ضاع</span></div>
            <div><b>{{ $st['rate'] !== null ? $st['rate'] . '%' : '—' }}</b><span>نسبة التحويل</span></div>
            <div><b>{{ $st['wa'] }}</b><span>ضغطة واتساب من الموقع</span></div>
        </div>
        <label class="ib-who">
            <select wire:model.live="who" class="fi-select-input">
                <option value="all">كل الموظفين</option>
                <option value="me">استفساراتي بس</option>
            </select>
        </label>
    </div>
    @if ($st['reasons'] || $st['wa_pages'])
        <div class="ib-notes">
            @if ($st['reasons'])<span>أكتر أسباب الضياع: @foreach ($st['reasons'] as $k => $n)<b>{{ \Modules\Catalog\Models\Inquiry::LOST_REASONS[$k] ?? $k }}</b> ({{ $n }})@if (! $loop->last) · @endif @endforeach</span>@endif
            @if ($st['wa_pages'])<span>واتساب اتضغط من: @foreach ($st['wa_pages'] as $k => $n)<b>{{ $pageNames[$k] ?? $k }}</b> ({{ $n }})@if (! $loop->last) · @endif @endforeach</span>@endif
        </div>
    @endif

    <div class="ib-board" x-data="{ drag: null, over: null }">
        @foreach ($cols as $col)
            <section class="ib-col ib-{{ $col['key'] }}" wire:key="col-{{ $col['key'] }}"
                     x-on:dragover.prevent="over = '{{ $col['key'] }}'" x-on:dragleave="over = null"
                     x-on:drop.prevent="if (drag) { $wire.move(drag, '{{ $col['key'] }}') } drag = null; over = null"
                     x-bind:class="over === '{{ $col['key'] }}' && 'is-over'">
                <header><span>{{ $col['label'] }}</span><x-filament::badge :color="$col['color']">{{ $col['cards']->count() }}</x-filament::badge></header>
                <div class="ib-cards">
                    @forelse ($col['cards'] as $r)
                        <article class="ib-card" draggable="true" wire:key="inq-{{ $r->id }}"
                                 x-on:dragstart="drag = {{ $r->id }}" x-on:dragend="drag = null">
                            <div class="ib-name"><b>{{ $r->name }}</b><small>{{ $r->created_at->diffForHumans() }}</small></div>
                            @if ($r->subject)<div class="ib-sub">{{ \Illuminate\Support\Str::limit($r->subject, 70) }}</div>@endif
                            <div class="ib-meta">
                                <span>{{ \Modules\Catalog\Models\Inquiry::CHANNELS[$r->channel] ?? $r->channel }}</span>
                                @if ($r->preferred_time)<span>🕘 {{ \Modules\Catalog\Models\Inquiry::TIMES[$r->preferred_time] ?? $r->preferred_time }}</span>@endif
                                @if ($r->handler)<span>👤 {{ $r->handler->name }}</span>@endif
                                @if ($r->status === 'lost' && $r->lost_reason)<span class="ib-reason">{{ \Modules\Catalog\Models\Inquiry::LOST_REASONS[$r->lost_reason] ?? $r->lost_reason }}</span>@endif
                            </div>
                            <div class="ib-actions">
                                <a href="{{ $r->whatsappUrl() }}" target="_blank" rel="noopener" class="ib-btn wa" @if ($r->status === 'new') wire:click="move({{ $r->id }}, 'contacted')" @endif>واتساب</a>
                                <a href="tel:{{ $r->phone }}" class="ib-btn" dir="ltr">{{ $r->phone }}</a>
                                {{-- P-5: بيعة من الاستفسار (العميل والطقم جاهزين) --}}
                                @if ($r->isOpen() && class_exists(\Modules\Stock\Filament\Resources\Sales\SaleResource::class) && \Modules\Stock\Filament\Resources\Sales\SaleResource::canCreate())
                                    <a href="{{ \Modules\Stock\Filament\Resources\Sales\SaleResource::getUrl('create', ['inquiry' => $r->id]) }}" class="ib-btn">🧾 بيعة</a>
                                @endif
                                <select class="ib-move" x-on:change="$wire.move({{ $r->id }}, $event.target.value); $event.target.value = ''">
                                    <option value="">انقل لـ…</option>
                                    @foreach (\Modules\Catalog\Models\Inquiry::STATUSES as $k => $l)@if ($k !== $r->status)<option value="{{ $k }}">{{ $l }}</option>@endif @endforeach
                                </select>
                            </div>
                        </article>
                    @empty
                        <p class="ib-empty">—</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    <style>
        .ib-top{display:flex;flex-wrap:wrap;gap:1rem;align-items:center;justify-content:space-between}
        .ib-stats{display:flex;flex-wrap:wrap;gap:.6rem}
        .ib-stats div{background:rgba(0,0,0,.04);border-radius:.75rem;padding:.5rem .9rem;display:grid;text-align:center;min-width:6.5rem}
        .dark .ib-stats div{background:rgba(255,255,255,.05)}
        .ib-stats b{font-size:1.3rem}.ib-stats span{font-size:.75rem;opacity:.75}
        .ib-who select{border-radius:.5rem;padding:.4rem .75rem;border:1px solid rgba(0,0,0,.15);background:transparent}
        .ib-notes{display:flex;flex-wrap:wrap;gap:.4rem 1.5rem;font-size:.82rem;opacity:.85}
        .ib-board{display:grid;grid-auto-flow:column;grid-auto-columns:minmax(15rem,1fr);gap:.75rem;overflow-x:auto;padding-bottom:.5rem;align-items:start}
        .ib-col{background:rgba(0,0,0,.035);border-radius:1rem;padding:.6rem;min-height:12rem;border:2px dashed transparent;transition:border-color .15s}
        .dark .ib-col{background:rgba(255,255,255,.035)}
        .ib-col.is-over{border-color:var(--primary-500,#dc2626)}
        .ib-col header{display:flex;justify-content:space-between;align-items:center;font-weight:800;padding:.2rem .3rem .6rem}
        .ib-cards{display:grid;gap:.5rem;max-height:70vh;overflow-y:auto}
        .ib-card{background:#fff;border-radius:.75rem;padding:.6rem .7rem;box-shadow:0 1px 3px rgba(0,0,0,.08);cursor:grab;display:grid;gap:.35rem;font-size:.85rem}
        .dark .ib-card{background:#18181b}
        .ib-card:active{cursor:grabbing}
        .ib-name{display:flex;justify-content:space-between;gap:.5rem}.ib-name small{opacity:.6;white-space:nowrap}
        .ib-sub{opacity:.85}.ib-meta{display:flex;flex-wrap:wrap;gap:.25rem .6rem;font-size:.75rem;opacity:.75}
        .ib-reason{color:#b45309;font-weight:700;opacity:1}
        .ib-actions{display:flex;gap:.35rem;flex-wrap:wrap;align-items:center}
        .ib-btn{font-size:.75rem;padding:.2rem .55rem;border-radius:999px;border:1px solid rgba(0,0,0,.12);text-decoration:none}
        .ib-btn.wa{background:#16a34a;color:#fff;border-color:#16a34a}
        .ib-move{font-size:.72rem;border-radius:.4rem;padding:.15rem .3rem;border:1px solid rgba(0,0,0,.12);background:transparent;margin-inline-start:auto}
        .ib-empty{text-align:center;opacity:.4;padding:1rem 0}
        .ib-won .ib-card{border-inline-start:3px solid #16a34a}.ib-lost .ib-card{opacity:.75}
    </style>
</x-filament-panels::page>
