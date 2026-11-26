<x-mail::message>
Hello {{ $name }},

{!! nl2br(e($body)) !!}

<x-mail::button :url="$url" color="primary">
{{ $button }}
</x-mail::button>

@if ($question)
<x-mail::panel>
You wrote:<br>
{!! nl2br(e($question)) !!}
</x-mail::panel>
@endif

Thanks,<br>
{{ setting('store_name') }}
</x-mail::message>
