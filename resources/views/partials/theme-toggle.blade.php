{{--
    Light/dark toggle. aria-pressed is kept in sync by resources/js/app.js.
    The sun shows in dark mode (switch to light), the moon in light mode.
--}}
<button
    type="button"
    data-theme-toggle
    aria-pressed="false"
    class="inline-flex size-11 items-center justify-center rounded-md text-muted transition-colors duration-200 hover:text-fg"
>
    <span class="sr-only">{{ __('ui.theme.toggle') }}</span>
    <svg class="theme-icon-sun size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <circle cx="12" cy="12" r="4"/>
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/>
    </svg>
    <svg class="theme-icon-moon size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
        <path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>
    </svg>
</button>
