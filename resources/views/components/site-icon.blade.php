{{--
    أيقونة في الموقع:  <x-site-icon name="house" class="h-6 w-6" />   ·   weight="fill" لتثبيت ستايل معيّن
    الاسم من IconPicker (Phosphor)، والستايل من الإعدادات ← المظهر. لو الاسم فاضي أو مش موجود ← مفيش حاجة.
--}}
@props(['name' => null, 'weight' => null])
@php($custom = \Modules\System\Support\Icons::customUrl($name))
@php($component = $custom ? null : \Modules\System\Support\Icons::component($name, $weight))
@if ($custom)
    {{-- F-85: أيقونة مرفوعة — جوه <svg> عشان تاخد نفس مقاسات أي أيقونة في الموقع، وكصورة (مفيش كود بيشتغل) --}}
    <svg viewBox="0 0 24 24" {{ $attributes->merge(['class' => 'shrink-0 site-ic-custom', 'aria-hidden' => 'true']) }}><image href="{{ $custom }}" x="0" y="0" width="24" height="24" preserveAspectRatio="xMidYMid meet" /></svg>
@elseif ($component)
    @svg($component, trim('shrink-0 ' . $attributes->get('class')), array_merge(['aria-hidden' => 'true'], $attributes->except('class')->getAttributes()))
@endif
