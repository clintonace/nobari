{{--
    The photo beside the sign-in forms (Phase 11 addition), for the talent
    pages (layouts/account-simple) and the admin (/admin/login, a Filament
    render hook in AdminPanelProvider). Styles: resources/css/auth-visual.css.

    Phones: the person stands on the top edge of the sign-in card.
    Large screens: a panel on the left with the person, a glow, floating chips
    and a short line of text; the form sits on the right.

    @include('partials.auth-visual', ['asset' => $asset])
--}}
@if ($asset?->image())
    <aside class="auth-visual" aria-label="{{ __('ui.people.auth_label') }}">
        <div class="auth-visual-glow" aria-hidden="true"></div>

        <p class="auth-visual-tagline">{{ __('ui.people.tagline') }}</p>

        <ul class="auth-visual-chips" aria-hidden="true">
            <li class="people-chip" style="--i: 0"><x-line-icon name="users" class="size-4" />{{ __('ui.people.chips.network') }}</li>
            <li class="people-chip" style="--i: 1"><x-line-icon name="globe" class="size-4" />{{ __('ui.people.chips.bridge') }}</li>
            <li class="people-chip" style="--i: 2"><x-line-icon name="chart" class="size-4" />{{ __('ui.people.chips.fields') }}</li>
        </ul>

        <x-person :asset="$asset" class="auth-visual-person" priority sizes="(min-width: 64rem) 34vw, 11rem" />
    </aside>
@endif
