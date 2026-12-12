{{-- طرق الدفع والتقسيط (النموذج) --}}
@include('site.home.boxes._head')
<div class="pay">
    @foreach ($d['groups'] as $g)
        <div class="pbox"><b>{{ $g['title'] }}</b><div class="chips">@foreach ((array) ($g['items'] ?? []) as $x)<span>{{ $x }}</span>@endforeach</div></div>
    @endforeach
</div>
