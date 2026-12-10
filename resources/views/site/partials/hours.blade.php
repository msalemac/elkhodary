{{-- مواعيد العمل: النهارده متعلّم + مفتوح دلوقتي --}}
@php($hours = $site['contact']['hours'])
@if ($hours['list'])
    @if ($hours['open_now'] !== null)
        <p class="mb-3">
            @if ($hours['open_now'])
                <span class="inline-flex items-center gap-1 rounded-full bg-green-100 px-3 py-1 text-xs font-bold text-green-800 dark:bg-green-900/40 dark:text-green-300">● {{ t('hours.open_now', 'مفتوحين دلوقتي') }}</span>
            @else
                <span class="inline-flex items-center gap-1 rounded-full bg-gray-200 px-3 py-1 text-xs font-bold text-gray-700 dark:bg-gray-800 dark:text-gray-300">● {{ t('hours.closed_now', 'مقفولين دلوقتي') }}</span>
            @endif
        </p>
    @endif
    <ul class="space-y-1 text-sm">
        @foreach ($hours['list'] as $day)
            <li class="flex justify-between gap-4 {{ $day['today'] ? 'font-bold ' . ($dark ?? false ? 'text-white' : 'text-brand') : '' }}">
                <span>{{ $day['day'] }}</span>
                <span dir="rtl">{{ $day['open'] ? $day['from'] . ' – ' . $day['to'] : t('hours.closed', 'إجازة') }}</span>
            </li>
        @endforeach
    </ul>
    @if ($site['contact']['hours_note'])
        <p class="mt-2 text-xs opacity-75">{{ $site['contact']['hours_note'] }}</p>
    @endif
@endif
