Hello{!! filled($name ?? null) ? ' '.$name : '' !!},

@foreach ($lines as $line)
{!! $line !!}

@endforeach
{!! $label !!}:
{!! $url !!}

{!! $reason !!}
Stop these reminders: {!! $unsubscribe !!}

{!! $site !!}
