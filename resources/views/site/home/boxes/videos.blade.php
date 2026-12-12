{{-- الفيديوهات — من المحتوى ← الفيديوهات --}}
@include('site.home.boxes._head')
<div class="vgrid">
    @foreach ($d['items'] as $video)
        @include('site.partials.video-card', ['video' => $video])
    @endforeach
</div>
