{{-- الأصناف (وصل حديثًا / مميزة / من قسم) — نفس كارت الموقع --}}
@include('site.home.boxes._head')
<div class="grid">
    @foreach ($d['cards'] as $card)
        <x-store.card :card="$card" />
    @endforeach
</div>
