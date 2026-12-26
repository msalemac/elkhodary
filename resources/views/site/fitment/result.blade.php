{{--
    🛞 نتيجة "اختار لعربيتك" (STEP 25 — 01 §9.3، 02 §4.2):
    التلخيص · ① مقاسات عربيتك الأصلية · ② اختار مقاس الجنط · ③ المتاح (جنوط/كاوتش في 4 درجات) · ④ الإضافات · ⑤ التحويلات
--}}
@extends('layouts.site')
@php
    $first = $cars->first();
    $carName = trim($make->label() . ' ' . ($first->model_ar ?: $first->model) . ' ' . $year);
    $base = route('fitment.result', ['make' => $make->slug, 'model' => $modelSlug, 'year' => $year]);
    $keep = array_filter(['car' => $car?->id ?? null, 'unsure' => ($unsure ?? false) ? 1 : null]);
@endphp
@section('title', t('fit.result.title', 'جنوط وكاوتش :car', ['car' => $carName]))
@section('description', t('fit.result.meta', 'مقاسات :car الأصلية (PCD والسنتر والجنط والكاوتش) والجنوط والكاوتش اللي تركب عليها من المتاح عندنا.', ['car' => $carName]))
@if (! (\Modules\Catalog\Support\Fitment\Engine::settings()->index_model_pages) || request()->query())
    @section('noindex', '1')
@endif
@include('site.partials.breadcrumb-schema', ['crumbs' => [[t('nav.home', 'الرئيسية'), url('/')], [t('fit.title', 'اختار لعربيتك'), route('fitment')], [$carName, null]], 'current' => $base])

@section('content')
    <section class="band">
        <div class="wrap fit">
            <nav class="crumbs"><a href="{{ url('/') }}">{{ t('nav.home', 'الرئيسية') }}</a><span>›</span><a href="{{ route('fitment') }}">{{ t('fit.title', 'اختار لعربيتك') }}</a><span>›</span><span>{{ $carName }}</span></nav>
            <h1 class="pt">{{ $carName }}</h1>

            @if ($chooseTrim)
                {{-- الخطوة 4: الفئة / الشكل (01 §9.1) --}}
                <div class="box">
                    <div class="flabel">{{ t('fit.trim_q', 'عربيتك أنهي فئة؟') }} <x-store.help key="fit.trim" /></div>
                    <p class="note">{{ t('fit.trim_hint', 'الموديل ده في السنة دي ليه أكتر من نسخة بمقاسات مختلفة. بُص على المقاس المكتوب على جنب الكاوتش.') }}</p>
                    <div class="fit-trims">
                        @foreach ($cars as $c)
                            <a class="box" href="{{ $base }}?car={{ $c->id }}">
                                <b>{{ $c->trim ?: $c->years() }}</b>
                                <small class="ltr">{{ $c->oeLabel() }} {{ $c->tire_sizes ? '· ' . implode(' / ', $c->tire_sizes) : '' }}</small>
                            </a>
                        @endforeach
                        <a class="box unsure" href="{{ $base }}?unsure=1"><b>{{ t('fit.unsure', 'مش متأكد') }}</b><small>{{ t('fit.unsure_sub', 'وريني مقاسات كل الفئات') }}</small></a>
                    </div>
                </div>
            @else
                <div class="fit-summary">{{ $r['summary'] }}</div>

                {{-- ① مقاسات عربيتك الأصلية --}}
                <div class="box fit-orig">
                    <div class="flabel">① {{ t('fit.orig', 'مقاسات عربيتك الأصلية') }} <x-store.help key="fit.orig" /></div>
                    @foreach (($unsure ?? false) ? $r['originals'] : [['label' => null, 'spec' => $r['original']]] as $o)
                        @php($sp = $o['spec'])
                        <dl>
                            @if ($o['label'])<dt class="trim">{{ $o['label'] }}</dt><dd></dd>@endif
                            {{-- F-81: كل مقاس في سطر لوحده بأيقونة و ⓘ --}}
                            @php($ask = t('fit.o.ask', 'اسألنا'))
                            @php($bolt = ($sp['lug_type'] ?? null) === 'bolt')
                            <dt><x-site-icon name="circle-dashed" /> {{ t('fit.o.rim', 'الجنط') }} <x-store.help key="fit.o.rim" /></dt><dd class="ltr">{{ ($sp['rims'] ?? []) ? implode(' / ', $sp['rims']) : $ask }}</dd>
                            <dt><x-site-icon name="tire" /> {{ t('fit.o.tire', 'الكاوتش') }} <x-store.help key="fit.o.tire" /></dt><dd class="ltr">{{ $sp['tires'] ? implode(' / ', $sp['tires']) : $ask }}</dd>
                            <dt><x-site-icon name="asterisk" /> {{ t('fit.o.pcd', 'عدد المسامير والمسافة (PCD)') }} <x-store.help key="attr.pcd" /></dt><dd class="ltr">{{ $sp['pcd'] ?: $ask }}</dd>
                            <dt><x-site-icon name="arrows-out-line-horizontal" /> {{ t('fit.o.et', 'البعد (ET)') }} <x-store.help key="attr.offset" /></dt><dd class="ltr">{{ $sp['offset'] ?: $ask }}</dd>
                            <dt><x-site-icon name="crosshair" /> {{ t('fit.o.cb', 'السنتر') }} <x-store.help key="attr.center_bore" /></dt><dd class="ltr">{{ $sp['cb'] ? $sp['cb'] . ' ' . t('fit.mm', 'مم') : $ask }}</dd>
                            <dt><x-site-icon name="nut" /> {{ $bolt ? t('fit.o.bolts', 'المسامير') : t('fit.o.nuts', 'الصواميل') }} <x-store.help key="fit.o.lug" /></dt><dd>{{ $sp['thread'] ? $sp['thread'] . ($sp['seat'] ? ' · ' . $sp['seat'] : '') : $ask }}</dd>
                            @if ($bolt)<dt><x-site-icon name="ruler" /> {{ t('fit.o.bolt_length', 'طول المسمار') }} <x-store.help key="fit.car.bolt_length" /></dt><dd>{{ $sp['bolt_length'] ? rtrim(rtrim(number_format((float) $sp['bolt_length'], 1, '.', ''), '0'), '.') . ' ' . t('fit.mm', 'مم') : $ask }}</dd>@endif
                            @if ($sp['tpms'] !== null)<dt><x-site-icon name="gauge" /> {{ t('fit.o.tpms', 'حساسات ضغط') }} <x-store.help key="fit.o.tpms" /></dt><dd>{{ $sp['tpms'] ? t('yes', 'نعم') : t('no', 'لا') }}</dd>@endif
                        </dl>
                    @endforeach
                    @if ($unsure ?? false)<p class="note">{{ t('fit.unsure_note', 'مش متأكد من الفئة؟ النتايج تحت بتراعي كل الفئات — واللي يختلف بينهم مكتوب "يتأكد بالمعاينة".') }}</p>@endif
                </div>

                {{-- ② اختار مقاس الجنط --}}
                <div class="box">
                    <div class="flabel">② {{ t('fit.pick_rim', 'اختار مقاس الجنط') }} <x-store.help key="fit.new_rim" /></div>
                    <div class="vpick" style="margin-top:8px">
                        @foreach ($r['rim_options'] as $d => $isOrig)
                            <a href="{{ $base }}?{{ http_build_query($keep + ['rim' => $d]) }}" class="{{ $d === $r['rim'] ? 'on' : '' }}" rel="nofollow">{{ $d }}"{{ $isOrig ? ' ' . t('fit.original', 'الأصلي') : '' }}</a>
                        @endforeach
                    </div>
                    @if ($r['inspect_upsize'])<p class="note insp">{{ t('fit.inspect_upsize', '⚠ تكبير كبير عن الأصلي — يُفضّل معاينة في المركز.') }}</p>@endif
                </div>

                {{-- ③ المتاح عندنا --}}
                <div class="fit-avail">
                    <h2 class="fit-sec">③ {{ t('fit.avail', 'المتاح عندنا') }}</h2>
                    @php($any = \Modules\Catalog\Support\Fitment\Engine::available($r['groups']) + count($r['groups']['rims']['confirm'] ?? []) + count($r['groups']['tires']['confirm'] ?? []))
                    @if ($any)
                        @foreach ($r['groups'] as $kind => $groups)
                            @include('site.fitment.groups', ['kind' => $kind, 'groups' => $groups])
                        @endforeach
                    @else
                        <div class="empty">
                            <b>{{ t('fit.none_found', 'مفيش حاجة متاحة دلوقتي على المقاس ده') }}</b>
                            <p class="note">{{ t('fit.none_sub', 'جرّب قطر جنط تاني فوق، أو سيب طلبك ونبلّغك أول ما ييجي — المواصفات متعبّية جاهزة.') }}</p>
                            <div class="chips">
                                @isset($r['notify']['rims'])<a class="btn b-line" href="{{ $r['notify']['rims'] }}">🔔 {{ t('fit.notify_rims', 'بلّغني بجنوط') }} {{ $r['rim'] }}"</a>@endisset
                                @isset($r['notify']['tires'])<a class="btn b-line" href="{{ $r['notify']['tires'] }}">🔔 {{ t('fit.notify_tires', 'بلّغني بكاوتش') }}</a>@endisset
                            </div>
                        </div>
                    @endif
                </div>

                {{-- ④ الإضافات المناسبة --}}
                @if ($r['addons'])
                    <div class="box">
                        <div class="flabel">④ {{ t('fit.addons', 'الإضافات المناسبة') }} <x-store.help key="fit.addons" /></div>
                        <div class="fit-addons">
                            @foreach ($r['addons'] as $a)
                                <div class="fit-addon">
                                    <div><b>{{ $a['title'] }}</b><small>{{ $a['why'] }}</small></div>
                                    @if ($a['card'])<a class="btn b-soft" href="{{ $a['card']['url'] }}">{{ t('fit.addon_have', 'متاح — شوفه') }}</a>
                                    @else<span class="note">{{ t('fit.addon_ask', 'اسألنا') }}</span>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                {{-- ⑤ تعديلات وتحويلات --}}
                <div class="box">
                    <div class="flabel">⑤ {{ t('fit.transforms', 'تعديلات وتحويلات') }} <x-store.help key="fit.transforms" /></div>
                    <div class="fit-table-wrap"><table class="fit-table stack">
                        <thead><tr><th>{{ t('fit.t.what', 'التحويل') }}</th><th>{{ t('fit.t.how', 'إزاي') }}</th><th>{{ t('fit.t.effect', 'التأثير') }}</th><th>{{ t('fit.t.available', 'المتاح') }}</th></tr></thead>
                        <tbody>
                            @foreach ($r['transforms'] as $tr)
                                <tr>
                                    <td><b>{{ $tr['title'] }}</b>@if ($tr['inspect'])<br><small class="insp">{{ t('fit.inspect', '⚠ يُفضّل معاينة في المركز') }}</small>@endif</td>
                                    <td style="white-space:normal" data-th="{{ t('fit.t.how', 'إزاي') }}">{{ $tr['how'] }}</td>
                                    <td data-th="{{ t('fit.t.effect', 'التأثير') }}">{{ $tr['effect'] }}</td>
                                    <td data-th="{{ t('fit.t.available', 'المتاح') }}">
                                        @if (isset($tr['rim']))<a href="{{ $base }}?{{ http_build_query($keep + ['rim' => $tr['rim']]) }}" style="color:var(--red-t);font-weight:800">{{ $tr['available'] ?? t('fit.t.see', 'شوف') }} ←</a>
                                        @else{{ $tr['available'] ?? '—' }}@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table></div>
                </div>

                {{-- H-2: شغل ركّبناه لنفس العربية --}}
                @include('site.jobs.on-page', ['cars' => $cars->pluck('id')->all()])

                @include('site.fitment.legend')

                <div class="fit-foot">
                    @if ($wa)<a class="btn b-wa" href="{{ $wa }}" target="_blank" rel="noopener"><x-site-icon name="whatsapp-logo" weight="fill" />{{ t('fit.send_us', 'مش فاهم النتيجة؟ ابعتهالنا') }}</a>@endif
                </div>
            @endif

            <details class="box" style="margin-top:16px">
                <summary style="cursor:pointer;font-weight:800">{{ t('fit.change_car', 'غيّر العربية') }}</summary>
                <div style="margin-top:10px">@include('site.fitment.box', ['makes' => $makes, 'tabs' => $tabs])</div>
            </details>

            @if ($credit)
                <p class="fit-credit"><a href="{{ \Modules\Catalog\Support\Fitment\Ankusi::CREDIT_URL }}" target="_blank" rel="noopener">{{ \Modules\Catalog\Support\Fitment\Ankusi::CREDIT }}</a></p>
            @endif
        </div>
    </section>
@endsection
