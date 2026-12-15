{{-- Editable email (App\Mail\TemplatedMail). Markdown: keep the lines below unindented. --}}
<x-mail::message>
{!! $templateBody !!}

@if (filled($buttonLabel) && filled($buttonUrl))
<x-mail::button :url="$buttonUrl">
{{ $buttonLabel }}
</x-mail::button>
@endif
</x-mail::message>
