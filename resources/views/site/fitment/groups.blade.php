{{-- ③ المتاح عندنا في 4 درجات (01 §9.3) — $kind: rims | tires · $groups: [direct, alt, addon, confirm] --}}
@php
    $heads = [
        'direct' => ['✅', t('fit.g.direct', 'يركب مباشرة')],
        'alt' => ['🔄', t('fit.g.alt', 'بديل مناسب')],
        'addon' => ['🔧', t('fit.g.addon', 'يركب بإضافة')],
        'confirm' => ['🟡', t('fit.g.confirm', 'محتاج تأكيد')],
    ];
    $total = collect($groups)->sum(fn ($g) => count($g));
@endphp
@if ($total)
    <div class="fit-kind" data-kind="{{ $kind }}">
        <h2 class="fit-kind-title">{{ $kind === 'rims' ? t('fit.rims', 'جنوط') : t('fit.tires', 'كاوتش') }} <small>({{ $total }})</small></h2>
        @foreach ($heads as $st => [$ic, $label])
            @if (! empty($groups[$st]))
                <div class="fit-group {{ $st }}">
                    <h3>{{ $ic }} {{ $label }} <small>({{ count($groups[$st]) }})</small> <x-store.help :key="'fit.g.' . $st" /></h3>
                    <div class="grid">
                        @foreach ($groups[$st] as $row)
                            <div class="fit-item">
                                <x-store.card :card="$row['card']" />
                                @if ($row['notes'] || ! empty($row['inspect']))
                                    <ul class="fit-notes">
                                        @foreach ($row['notes'] as $n)<li>{{ $n }}</li>@endforeach
                                        @if (! empty($row['inspect']))<li class="insp">{{ t('fit.inspect', '⚠ يُفضّل معاينة في المركز') }}</li>@endif
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </div>
@endif
