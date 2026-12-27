{{-- فلتر واحد (FIX-41): الاسم + ⓘ (نسخة العميل من شرح الخاصية attr.{key})
     F-87: شرايح تختار منها أكتر من قيمة (13 · 14 · 16 ← "أو") — نعم/لا بيفضل قايمة --}}
@php($chosen = array_map('strval', $selected[$key] ?? []))
@if ($f['attr']->type === 'boolean')
    <label class="fsel" for="f-{{ $key }}">
        <span class="flabel">{{ $f['label'] }} <x-store.help :key="'attr.' . $key" /></span>
        <select id="f-{{ $key }}" name="f[{{ $key }}]" class="{{ $chosen ? 'on' : '' }}">
            <option value="">{{ t('store.cat.any', 'الكل') }}</option>
            @foreach ($f['options'] as $value => $label)
                <option value="{{ $value }}" @selected(in_array((string) $value, $chosen, true))>{{ $label }}</option>
            @endforeach
        </select>
    </label>
@else
    <fieldset class="fsel fchips {{ $chosen ? 'on' : '' }}">
        <legend class="flabel">{{ $f['label'] }} <x-store.help :key="'attr.' . $key" />
            @if ($chosen)<small class="fcount">{{ count($chosen) }}</small>@endif
        </legend>
        <div class="chips">
            @foreach ($f['options'] as $value => $label)
                <label class="chip">
                    <input type="checkbox" name="f[{{ $key }}][]" value="{{ $value }}" @checked(in_array((string) $value, $chosen, true))>
                    <span>{{ $label }}</span>
                </label>
            @endforeach
        </div>
    </fieldset>
@endif
