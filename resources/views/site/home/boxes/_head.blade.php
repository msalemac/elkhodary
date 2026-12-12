{{-- عنوان البوكس + سطر + زرار "الكل" --}}
@if ($box->opt('title') || $box->opt('lead') || $box->opt('button_label'))
    <div class="head">
        <div>
            @if ($box->opt('title'))<h2>{{ $box->opt('title') }}</h2>@endif
            @if ($box->opt('lead'))<p class="lead" @isset($light) style="color:#a1a1aa" @endisset>{{ $box->opt('lead') }}</p>@endif
        </div>
        @if ($box->opt('button_label') && $box->opt('button_url'))
            <a class="btn b-soft" href="{{ $box->opt('button_url') }}">{{ $box->opt('button_label') }}</a>
        @endif
    </div>
@endif
