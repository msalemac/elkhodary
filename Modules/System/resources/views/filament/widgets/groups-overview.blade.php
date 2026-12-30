{{-- 🏠 لوحة البداية (GroupsOverview) — الألوان من Nav، والحواف والظلال من متغيرات PanelTheme --}}
@php
    use Modules\System\Support\Nav;
@endphp
<x-filament-widgets::widget>
    <style>
        .elk-dash{display:flex;flex-direction:column;gap:1.25rem}
        .elk-dash a{text-decoration:none;color:inherit}
        .elk-dash-head{display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:.75rem}
        .elk-dash-head h2{margin:0;font-size:1.6rem;font-weight:800}
        .elk-dash-head p{margin:.2rem 0 0;color:rgb(91 98 117)}
        .elk-dash-actions{display:flex;flex-wrap:wrap;gap:.5rem}
        .elk-dash-btn{display:inline-flex;align-items:center;gap:.5rem;min-height:2.75rem;padding:0 1.1rem;border-radius:var(--elk-r,.5rem);background:color-mix(in srgb,var(--c) 82%,#000);color:#fff!important;font-weight:700;box-shadow:0 6px 14px color-mix(in srgb,var(--c) 35%,transparent)}
        .elk-dash-btn svg{width:1.15rem;height:1.15rem}
        .elk-dash-stats{display:grid;gap:.75rem;grid-template-columns:repeat(auto-fit,minmax(11rem,1fr))}
        .elk-card{background:#fff;border:1px solid rgb(230 232 238);border-radius:var(--elk-rl,.875rem);box-shadow:0 1px 2px rgb(16 24 40/.05),0 4px 12px rgb(16 24 40/.05)}
        .dark .elk-card{background:rgb(24 24 27);border-color:rgb(255 255 255/.08)}
        .elk-stat{padding:1rem;display:flex;flex-direction:column;gap:.25rem;border-top:3px solid var(--c)}
        .elk-stat span{font-size:.82rem;color:rgb(82 88 104)}.dark .elk-stat span{color:rgb(161 161 170)}
        .elk-stat strong{font-size:1.75rem;font-weight:800;line-height:1.2}
        .elk-dash-groups{display:grid;gap:1rem;grid-template-columns:repeat(auto-fill,minmax(17rem,1fr))}
        .elk-group{padding:1.25rem;display:flex;flex-direction:column;gap:.75rem}
        .elk-tile{width:3.25rem;height:3.25rem;border-radius:var(--elk-rl,.875rem);background:linear-gradient(135deg,color-mix(in srgb,var(--c) 72%,#fff) 0%,var(--c) 52%,color-mix(in srgb,var(--c) 72%,#000) 100%);color:#fff;display:grid;place-items:center;box-shadow:0 8px 18px color-mix(in srgb,var(--c) 32%,transparent),inset 0 1px 0 rgb(255 255 255/.28);transition:transform .3s cubic-bezier(.34,1.56,.64,1),box-shadow .3s ease}
        .elk-group{transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}.elk-group:hover{transform:translateY(-3px);border-color:color-mix(in srgb,var(--c) 40%,transparent);box-shadow:0 14px 30px color-mix(in srgb,var(--c) 18%,transparent)}
        .elk-group:hover .elk-tile{transform:scale(1.08) rotate(-6deg);box-shadow:0 12px 24px color-mix(in srgb,var(--c) 45%,transparent),inset 0 1px 0 rgb(255 255 255/.28)}
        .elk-dash-btn{transition:transform .2s ease,filter .2s ease}.elk-dash-btn:hover{transform:translateY(-2px);filter:brightness(1.08)}
        @media (prefers-reduced-motion:reduce){.elk-tile,.elk-group,.elk-dash-btn{transition:none!important;transform:none!important}}
        .elk-tile svg{width:1.7rem;height:1.7rem}
        .elk-group h3{margin:0;font-size:1.1rem;font-weight:800}
        .elk-group p{margin:.15rem 0 0;font-size:.85rem;color:rgb(91 98 117)}
        .elk-chips{display:flex;flex-wrap:wrap;gap:.4rem}
        .elk-chip{display:inline-flex;align-items:center;gap:.35rem;font-size:.8rem;font-weight:700;padding:.35rem .75rem;border-radius:9999px;background:color-mix(in srgb,var(--c) 11%,transparent);color:color-mix(in srgb,var(--c) 75%,#000)!important}
        .dark .elk-chip{color:color-mix(in srgb,var(--c) 55%,#fff)!important}
        .elk-chip b{background:var(--c);color:#fff;border-radius:9999px;padding:0 .4rem;font-size:.7rem}
        .elk-progress{height:.5rem;border-radius:9999px;background:color-mix(in srgb,var(--c) 14%,transparent);overflow:hidden}
        .elk-progress i{display:block;height:100%;background:var(--c);border-radius:9999px}
        .elk-steps{display:flex;flex-direction:column;gap:.3rem;font-size:.85rem}
        .elk-steps a{display:flex;align-items:center;gap:.4rem}
        .elk-steps .ok{color:rgb(22 163 74);font-weight:800}
        .elk-steps .no{color:rgb(156 163 175)}
        /* FIX-136: أزرار الدخول السريع */
        .elk-quick{display:grid;gap:.85rem;grid-template-columns:repeat(auto-fill,minmax(10.5rem,1fr))}
        .elk-q{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:.6rem;min-height:8.5rem;padding:1rem .75rem;text-align:center;border-radius:var(--elk-rl,.875rem);border:1px solid color-mix(in srgb,var(--c) 25%,rgb(230 232 238));background:linear-gradient(160deg,color-mix(in srgb,var(--c) 10%,#fff),#fff 70%);transition:transform .25s ease,box-shadow .25s ease,border-color .25s ease}
        .dark .elk-q{background:linear-gradient(160deg,color-mix(in srgb,var(--c) 22%,rgb(24 24 27)),rgb(24 24 27) 70%);border-color:color-mix(in srgb,var(--c) 35%,rgb(255 255 255/.08))}
        .elk-q:hover,.elk-q:focus-visible{transform:translateY(-4px);border-color:var(--c);box-shadow:0 14px 28px color-mix(in srgb,var(--c) 25%,transparent)}
        .elk-q .elk-tile{width:3.75rem;height:3.75rem}
        .elk-q:hover .elk-tile{transform:scale(1.08) rotate(-6deg)}
        .elk-q b{font-size:1.05rem;font-weight:800;line-height:1.3}
        .elk-q small{font-size:.75rem;color:rgb(107 114 128)}.dark .elk-q small{color:rgb(161 161 170)}
        @media (max-width:640px){.elk-quick{grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}.elk-q{min-height:7.25rem}.elk-q .elk-tile{width:3rem;height:3rem}}
        @media (prefers-reduced-motion:reduce){.elk-q{transition:none!important;transform:none!important}}
    </style>

    <div class="elk-dash">
        <div class="elk-dash-head">
            <div>
                <h2>{{ $greeting }}</h2>
                <p>اختار المجموعة اللي هتشتغل فيها، أو ابدأ من الاختصارات.</p>
            </div>
            @if ($actions)
                <div class="elk-dash-actions">
                    @foreach ($actions as $a)
                        @php
                            $c = $a['group'] ? (Nav::groups()[$a['group']]['color'] ?? '#2563EB') : '#2563EB';
                        @endphp
                        <a href="{{ $a['url'] }}" class="elk-dash-btn" style="--c: {{ $c }}">
                            @svg(Nav::icon($a['icon']), '', ['aria-hidden' => 'true'])
                            {{ $a['label'] }}
                        </a>
                    @endforeach
                </div>
            @endif
        </div>

        @if ($quick)
            <div class="elk-quick" role="navigation" aria-label="دخول سريع">
                @foreach ($quick as $q)
                    <a href="{{ $q['url'] }}" class="elk-q" style="--c: {{ $q['color'] }}">
                        <span class="elk-tile">@svg($q['icon'], '', ['aria-hidden' => 'true'])</span>
                        <b>{{ $q['label'] }}</b>
                        @if ($q['group'])<small>{{ $q['group'] }}</small>@endif
                    </a>
                @endforeach
            </div>
        @endif

        @if ($stats)
            <div class="elk-dash-stats">
                @foreach ($stats as $s)
                    @php
                        $c = Nav::groups()[$s['group']]['color'] ?? '#64748B';
                    @endphp
                    <a href="{{ $s['url'] ?? '#' }}" class="elk-card elk-stat" style="--c: {{ $c }}">
                        <span>{{ $s['label'] }}</span>
                        <strong>{{ $s['value'] }}</strong>
                    </a>
                @endforeach
            </div>
        @endif

        <div class="elk-dash-groups">
            @foreach ($cards as $g)
                <div class="elk-card elk-group" style="--c: {{ $g['color'] }}">
                    <span class="elk-tile">@svg(Nav::icon($g['icon'] ?? 'squares-four'), '', ['aria-hidden' => 'true'])</span>
                    <div>
                        <h3>{{ $g['label'] }}</h3>
                        @if (! empty($g['desc']))
                            <p>{{ $g['desc'] }}</p>
                        @endif
                    </div>

                    <div class="elk-chips">
                        @foreach (array_slice($g['items'], 0, 4) as $item)
                            <a href="{{ $item['url'] }}" class="elk-chip">
                                {{ $item['label'] }}
                                @if (filled($item['badge']))
                                    <b>{{ $item['badge'] }}</b>
                                @endif
                            </a>
                        @endforeach
                    </div>

                    @php
                        $done = collect($g['steps'])->where('done', true)->count();
                        $total = count($g['steps']);
                    @endphp
                    @if ($total && $done < $total)
                        <div style="display: flex; justify-content: space-between; font-size: .8rem; color: rgb(91 98 117)">
                            <span>خطوات الإعداد</span><strong style="color: {{ $g['color'] }}">{{ $done }} من {{ $total }}</strong>
                        </div>
                        <div class="elk-progress"><i style="width: {{ round($done / $total * 100) }}%"></i></div>
                        <div class="elk-steps">
                            @foreach ($g['steps'] as $n => $step)
                                <a href="{{ $step['url'] ?? '#' }}">
                                    <span class="{{ $step['done'] ? 'ok' : 'no' }}">{{ $step['done'] ? '✓' : '○' }}</span>
                                    {{ $n + 1 }}. {{ $step['label'] }}
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </div>
</x-filament-widgets::widget>
