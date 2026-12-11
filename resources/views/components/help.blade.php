{{--
    ⓘ في الموقع (للعميل):  <x-help key="attr.pcd" />
    بيظهر بس لو الشرح موجود ومتاح للموقع (area = site أو both). الضغط بيفتح/يقفل الشرح.
--}}
@props(['key'])
@php($h = \Modules\System\Support\Help::get($key, 'site'))
@if ($h)
    <span class="relative inline-block align-middle" data-help>
        <button type="button" data-help-toggle aria-label="{{ $h['title'] }}" title="{{ $h['short'] ?: $h['title'] }}"
                class="inline-flex h-6 w-6 items-center justify-center rounded-full text-gray-400 transition hover:bg-brand/10 hover:text-brand">
            <x-site-icon name="info" class="h-5 w-5" />
        </button>
        <span data-help-body hidden
              class="absolute z-50 mt-2 w-72 rounded-2xl bg-white p-4 text-sm leading-7 text-gray-700 shadow-2xl ring-1 ring-gray-200 start-0 dark:bg-gray-900 dark:text-gray-200 dark:ring-white/10">
            <strong class="mb-1 block text-navy dark:text-white">{{ $h['title'] }}</strong>
            {{ \Modules\System\Support\Help::html($h['body_customer'] ?: $h['short']) }}
        </span>
    </span>
@endif
