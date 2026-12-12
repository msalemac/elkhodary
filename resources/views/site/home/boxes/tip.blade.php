{{-- شريط نصيحة أحمر (النموذج) — *الكلمة* بتتميّز --}}
@php
    $text = preg_replace('/\*([^*]+)\*/u', '<span class="ltr">$1</span>', e($box->opt('text')));
@endphp
<section class="tip" @if ($inline) style="border-radius:var(--rl)" @endif>
    <div class="wrap">
        <p>{!! $text !!}</p>
        @if ($box->opt('button_label') && $box->opt('button_url'))
            <a class="btn" href="{{ $box->opt('button_url') }}">{{ $box->opt('button_label') }}</a>
        @endif
    </div>
</section>
