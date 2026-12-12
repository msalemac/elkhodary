{{-- فلتر واحد (FIX-41): الاسم + ⓘ (نسخة العميل من شرح الخاصية attr.{key}) + القايمة --}}
<label class="fsel">
    <span class="flabel">{{ $f['label'] }} <x-store.help :key="'attr.' . $key" /></span>
    <select name="f[{{ $key }}]" class="{{ isset($selected[$key]) ? 'on' : '' }}">
        <option value="">{{ t('store.cat.any', 'الكل') }}</option>
        @foreach ($f['options'] as $value => $label)
            <option value="{{ $value }}" @selected(($selected[$key] ?? null) === (string) $value)>{{ $label }}</option>
        @endforeach
    </select>
</label>
