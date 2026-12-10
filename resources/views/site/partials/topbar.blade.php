<div class="bg-navy text-white text-sm">
    <div class="mx-auto max-w-7xl px-4 py-2 text-center">
        @if ($site['look']['top_bar']['link'])
            <a href="{{ $site['look']['top_bar']['link'] }}" class="hover:underline">{{ $site['look']['top_bar']['text'] }}</a>
        @else
            {{ $site['look']['top_bar']['text'] }}
        @endif
    </div>
</div>
