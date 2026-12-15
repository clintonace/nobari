{{-- Arrow text link to a CMS link target. @include('blocks.partials.link', ['label' => ..., 'target' => ...]) --}}
@php($url = \App\Support\LinkTarget::url($target ?? null))
@if ($url && filled($label ?? null))
    <a href="{{ $url }}" class="group mt-8 inline-flex min-h-11 items-center gap-2 text-sm font-semibold text-accent hover:underline">
        {{ $label }}
        <x-line-icon name="arrow-right" class="size-4 transition-transform duration-200 group-hover:translate-x-0.5" />
    </a>
@endif
