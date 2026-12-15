{{--
    <x-glass-card as="article">...</x-glass-card>
    Glass is for cards, panels and bars only: never whole sections, long text or long lists.
--}}
@props([
    'as' => 'div',
])

<{{ $as }} {{ $attributes->class('glass p-6 sm:p-8') }}>
    {{ $slot }}
</{{ $as }}>
