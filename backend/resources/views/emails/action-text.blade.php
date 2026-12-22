Hello{!! filled($name ?? null) ? ' '.$name : '' !!},

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $label !!}:
{!! $url !!}

{!! $note !!}

{!! $site !!}
