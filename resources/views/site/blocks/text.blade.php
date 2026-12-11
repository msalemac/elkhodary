{{-- نص حر من المحرر --}}
<section class="py-12 {{ $bg }}">
    <div class="mx-auto max-w-4xl px-4">
        @include('site.blocks._heading')
        <div class="page-content {{ $onDark ? 'text-white/90' : '' }}">{!! $block->opt('content') !!}</div>
    </div>
</section>
