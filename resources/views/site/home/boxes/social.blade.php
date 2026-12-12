{{-- تابعنا — الروابط من الإعدادات ← السوشيال --}}
@include('site.home.boxes._head')
<div class="socgrid">
    @foreach ($d['links'] as $l)
        <a class="soccard" href="{{ $l['url'] }}" target="_blank" rel="noopener">
            <span class="ic2"><x-site-icon :name="$l['icon']" weight="fill" /></span>
            <b>{{ $l['name'] }}</b>
        </a>
    @endforeach
</div>
