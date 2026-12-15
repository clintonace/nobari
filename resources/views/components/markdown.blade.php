{{--
    CMS text written in Markdown. Raw HTML and unsafe links (javascript:, data:)
    are stripped, so editor content can never inject scripts.
    <x-markdown :text="$data['body']" class="text-lg" />
--}}
@props(['text' => null])

@if (filled($text))
    <div {{ $attributes->class('cms-text') }}>
        {!! \Illuminate\Support\Str::markdown($text, ['html_input' => 'strip', 'allow_unsafe_links' => false]) !!}
    </div>
@endif
