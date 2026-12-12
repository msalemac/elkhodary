{{-- الشريط العلوي (المظهر ← الموقع ← الشريط العلوي) --}}
<div class="topbar">
    @if ($site['look']['top_bar']['link'])
        <a href="{{ $site['look']['top_bar']['link'] }}">{{ $site['look']['top_bar']['text'] }}</a>
    @else
        {{ $site['look']['top_bar']['text'] }}
    @endif
</div>
