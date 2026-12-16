{{-- 🧾 /r/{token} (V-1) — تقرير زيارة للعميل · من غير أسعار ولا ملاحظات داخلية · noindex --}}
@extends('layouts.site')

@section('title', t('visits.report.title', 'تقرير زيارة') . ' ' . $v->number)
@section('description', t('visits.report.description', 'تقرير زيارة عربيتك في مركز الخضري.'))

@push('head')
    <meta name="robots" content="noindex, nofollow">
    <style>
        .vr{display:grid;gap:14px}.vr-head{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;align-items:flex-start}
        .vr-car{font-size:22px;font-weight:900;margin:0}.vr-plate{display:inline-flex;gap:8px;align-items:center;border:2px solid var(--ink);border-radius:8px;padding:2px 10px;font-weight:800;margin-top:6px}
        .vr-meta{display:flex;flex-wrap:wrap;gap:8px}.vr-meta span{background:var(--soft,rgba(127,127,127,.1));border-radius:99px;padding:4px 12px;font-size:14px}
        .vr-tbl{width:100%;border-collapse:collapse;font-size:15px}.vr-tbl th,.vr-tbl td{padding:8px 6px;border-bottom:1px solid var(--line);text-align:start}
        .vr-tbl td.n{direction:ltr;text-align:center;font-weight:700;white-space:nowrap}.vr-tbl th.n{text-align:center}.vr-tbl td.after{color:#16a34a}
        .vr-next{border-color:var(--red);display:flex;gap:14px;align-items:center;flex-wrap:wrap}.vr-next b{font-size:20px}
        .vr-files{display:grid;grid-template-columns:repeat(auto-fill,minmax(140px,1fr));gap:10px}.vr-files a{display:grid;gap:6px;border:1px solid var(--line);border-radius:12px;padding:8px;text-align:center;font-weight:700}
        .vr-files img{width:100%;aspect-ratio:4/3;object-fit:cover;border-radius:8px}
        @media print{.s-header,.s-footer,.fab,.mnav,.vr-acts{display:none!important}}
    </style>
@endpush

@section('content')
    <section class="band">
        <div class="wrap vr" style="max-width:820px">
            <div class="box vr-head">
                <div>
                    <p class="note" style="margin:0">{{ t('visits.report.title', 'تقرير زيارة') }} · <span class="ltr">{{ $v->number }}</span></p>
                    <h1 class="vr-car">{{ $v->car?->label() }}</h1>
                    @if ($v->car?->plate())
                        <span class="vr-plate">{{ $v->car->plate() }}</span>
                    @endif
                </div>
                <div class="vr-meta">
                    <span>📅 {{ $v->visited_at?->format('Y-m-d') }}</span>
                    @if ($v->odometer)<span>🛣️ {{ number_format($v->odometer) }} كم</span>@endif
                    @if ($v->technician)<span>🔧 {{ $v->technician }}</span>@endif
                </div>
            </div>

            @if ($v->services->isNotEmpty())
                <div class="box">
                    <h2 class="bk-h3" style="margin-top:0">{{ t('visits.report.services', 'اللي اتعمل') }}</h2>
                    <div class="chips">
                        @foreach ($v->services as $svc)
                            <span>{{ $svc->name }}</span>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($readings)
                <div class="box">
                    <h2 class="bk-h3" style="margin-top:0">{{ t('visits.report.readings', 'قراءات جهاز Hunter') }} <x-store.help key="site.visit.readings" /></h2>
                    <div style="overflow-x:auto">
                        <table class="vr-tbl">
                            <thead><tr><th>{{ t('visits.report.reading', 'القراءة') }}</th><th class="n">{{ t('visits.report.before', 'قبل') }}</th><th class="n">{{ t('visits.report.after', 'بعد') }}</th></tr></thead>
                            <tbody>
                                @foreach ($readings as $r)
                                    <tr>
                                        <td>{{ $r['label'] }}</td>
                                        <td class="n">{{ $r['before'] !== null && $r['before'] !== '' ? $r['before'] . $r['unit'] : '—' }}</td>
                                        <td class="n after">{{ $r['after'] !== null && $r['after'] !== '' ? $r['after'] . $r['unit'] : '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            @if ($v->customer_notes)
                <div class="box page-content">
                    <h2 class="bk-h3" style="margin-top:0">{{ t('visits.report.notes', 'ملاحظة الفني') }}</h2>
                    <p style="margin:0">{!! nl2br(e($v->customer_notes)) !!}</p>
                </div>
            @endif

            @if ($files->isNotEmpty())
                <div class="box">
                    <h2 class="bk-h3" style="margin-top:0">{{ t('visits.report.files', 'الملفات') }}</h2>
                    <div class="vr-files">
                        @foreach ($files as $f)
                            <a href="{{ $f['url'] }}" target="_blank" rel="noopener">
                                @if ($f['img'])<img src="{{ $f['url'] }}" alt="{{ $f['name'] }}" loading="lazy">@else<span style="font-size:40px">📄</span>@endif
                                {{ $f['name'] }}
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif

            @if ($v->next_due_date || $v->next_due_km)
                <div class="box vr-next">
                    <span style="font-size:34px">🗓️</span>
                    <div>
                        <div class="note">{{ t('visits.report.next', 'ميعاد الضبط الجاي') }} <x-store.help key="site.visit.next" /></div>
                        <b>
                            @if ($v->next_due_date){{ $v->next_due_date->format('Y-m-d') }}@endif
                            @if ($v->next_due_date && $v->next_due_km) {{ t('visits.report.or', 'أو') }} @endif
                            @if ($v->next_due_km){{ number_format($v->next_due_km) }} كم@endif
                        </b>
                        <div class="note">{{ t('visits.report.next_hint', 'أيهما يجي الأول') }}</div>
                    </div>
                </div>
            @endif

            @if ($s?->report_note)
                <p class="note">{{ $s->report_note }}</p>
            @endif

            <div class="cta-row vr-acts">
                @if ($v->centerWhatsapp())
                    <a class="btn b-wa" href="{{ $v->centerWhatsapp() }}" target="_blank" rel="noopener">{{ t('visits.report.wa', 'كلّمنا على واتساب') }}</a>
                @endif
                @if ($review)
                    <a class="btn b-line" href="{{ $review }}" target="_blank" rel="noopener">⭐ {{ t('visits.report.review', 'قيّمنا على جوجل') }}</a>
                @endif
                <button class="btn b-soft" type="button" onclick="window.print()">🖨️ {{ t('visits.report.print', 'اطبع / احفظ PDF') }}</button>
            </div>
        </div>
    </section>
@endsection
