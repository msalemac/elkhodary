{{-- 🧱 بلوك الأرقام (S-3) — المصادر التلقائية بتتحسب من البيانات --}}
@php($rows = collect((array) ($d['items'] ?? []))->map(fn ($i) => ['n' => \Modules\Services\Support\ExtraBlocks::value((array) $i), 'i' => (array) $i])->filter(fn ($r) => $r['n'] !== null && filled($r['i']['label'] ?? null)))
@if ($rows->isNotEmpty())
    <div class="bk-stats">
        @if (filled($d['title'] ?? null))<h3 class="bk-h3">{{ $d['title'] }}</h3>@endif
        <div class="bk-stats-row">
            @foreach ($rows as $r)
                <div class="bk-stat"><b data-count="{{ $r['n'] }}">{{ number_format($r['n']) }}{{ $r['i']['suffix'] ?? '' }}</b><span>{{ $r['i']['label'] }}</span></div>
            @endforeach
        </div>
    </div>
@endif
