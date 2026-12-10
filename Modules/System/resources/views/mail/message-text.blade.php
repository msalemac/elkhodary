{!! $heading !!}

@foreach ($lines as $line)
{!! $line !!}

@endforeach
@if ($actionText && $actionUrl)
{!! $actionText !!}: {!! $actionUrl !!}

@endif
—
{!! $brand['name'] !!}
{!! $brand['url'] !!}
