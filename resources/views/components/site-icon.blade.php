{{--
    أيقونة في الموقع:  <x-site-icon name="house" class="h-6 w-6" />   ·   weight="fill" لتثبيت ستايل معيّن
    الاسم من IconPicker (Phosphor)، والستايل من الإعدادات ← المظهر. لو الاسم فاضي أو مش موجود ← مفيش حاجة.
--}}
@props(['name' => null, 'weight' => null])
@php($component = \Modules\System\Support\Icons::component($name, $weight))
@if ($component)
    @svg($component, trim('shrink-0 ' . $attributes->get('class')), array_merge(['aria-hidden' => 'true'], $attributes->except('class')->getAttributes()))
@endif
